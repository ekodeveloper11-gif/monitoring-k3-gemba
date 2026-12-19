<?php

namespace App\Http\Controllers;

use App\Models\GembaLocation;
use App\Models\GembaSchedule;
use App\Models\GembaWalk;
use App\Models\InspectionTemplate;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GembaScheduleController extends Controller
{
    private const SYSTEM_ADMIN_EMAIL = 'admin@bevananda.co.id';

    private const MONTH_LABELS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request): View
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->integer('month', (int) now()->month);
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }

        // Sinkronisasi otomatis: jika sudah ada dokumen GembaWalk pada bulan/tahun/lokasi/auditor tsb -> completed
        $this->syncScheduleStatuses($year, $month);

        $query = GembaSchedule::query()
            ->where('year', $year)
            ->where('month', $month)
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->with([
                'auditor.homeLocation:id,name',
                'auditor.picLocations:id,name',
                'location:id,name',
                'template:id,title,category',
                'gembaWalk:id,document_number,status',
            ]);

        if ($request->filled('category') && array_key_exists($request->string('category')->toString(), GembaWalk::CATEGORIES)) {
            $query->where('category', $request->string('category')->toString());
        }
        if ($request->filled('status') && array_key_exists($request->string('status')->toString(), GembaSchedule::STATUSES)) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('gemba_location_id')) {
            $query->where('gemba_location_id', $request->integer('gemba_location_id'));
        }
        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->whereHas('auditor', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $schedules = $query->orderBy('id')->get();

        $allMonthSchedules = GembaSchedule::where('year', $year)
            ->where('month', $month)
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->get();
        $totalCount = $allMonthSchedules->count();
        $completedCount = $allMonthSchedules->where('status', GembaSchedule::STATUS_COMPLETED)->count();
        $kpi = [
            'total' => $totalCount,
            'completed' => $completedCount,
            'pending' => $totalCount - $completedCount,
            'percent' => $totalCount > 0 ? round(($completedCount / $totalCount) * 100, 1) : 0.0,
        ];

        $locations = GembaLocation::active()->with('pics:id,name')->orderBy('name')->get();
        $locationCounts = $allMonthSchedules->groupBy('gemba_location_id')->map->count();

        $currentYear = (int) now()->year;
        $years = collect([$currentYear - 1, $currentYear, $currentYear + 1])->unique()->sortDesc()->values();

        return view('gemba.schedules', [
            'schedules' => $schedules,
            'kpi' => $kpi,
            'locations' => $locations,
            'locationCounts' => $locationCounts,
            'auditors' => User::where('is_active', true)
                ->where('role', '!=', User::ROLE_VIEWER)
                ->where('email', '!=', self::SYSTEM_ADMIN_EMAIL)
                ->with(['homeLocation:id,name', 'picLocations:id,name'])
                ->orderBy('name')
                ->get(),
            'templates' => InspectionTemplate::active()->orderBy('category')->orderBy('title')->get(['id', 'title', 'category']),
            'categories' => GembaWalk::CATEGORIES,
            'statuses' => GembaSchedule::STATUSES,
            'months' => self::MONTH_LABELS,
            'years' => $years,
            'selectedYear' => $year,
            'selectedMonth' => $month,
        ]);
    }

    /**
     * Cek apakah user dilarang menggemba lokasi tertentu (karena Gedung Asal atau PIC Area / kolom merah).
     */
    protected function forbiddenReason(User $auditor, int $locationId): ?string
    {
        if ((int) $auditor->home_gemba_location_id === $locationId) {
            return "{$auditor->name} tidak boleh menggemba gedung asalnya sendiri.";
        }

        $isPic = DB::table('gemba_location_user')
            ->where('gemba_location_id', $locationId)
            ->where('user_id', $auditor->id)
            ->exists();

        if ($isPic) {
            return "{$auditor->name} adalah PIC Area gedung tersebut (area terlarang/merah) sehingga tidak boleh menggemba area tersebut.";
        }

        return null;
    }

    /**
     * Auto-generate jadwal Gemba bulanan dengan rotasi seimbang & anti-Gedung Asal + anti-PIC Area.
     */
    public function generate(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin yang dapat men-generate jadwal Gemba.');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'overwrite' => ['nullable', 'boolean'],
        ]);

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $overwrite = $request->boolean('overwrite', false);

        $locations = GembaLocation::active()->with('pics:id')->orderBy('id')->get();
        if ($locations->count() < 2) {
            return back()->withErrors(['generate' => 'Minimal harus ada 2 Master Lokasi aktif agar rotasi anti-area sendiri dapat berjalan.']);
        }

        $auditors = User::where('is_active', true)
            ->where('role', '!=', User::ROLE_VIEWER)
            ->where('email', '!=', self::SYSTEM_ADMIN_EMAIL)
            ->with('picLocations:id')
            ->orderBy('id')
            ->get();

        if ($auditors->isEmpty()) {
            return back()->withErrors(['generate' => 'Tidak ada user/auditor aktif untuk dijadwalkan.']);
        }

        // Ambil jadwal bulan sebelumnya agar tidak menggemba gedung yang sama berturut-turut
        $prevMonth = $month === 1 ? 12 : $month - 1;
        $prevYear = $month === 1 ? $year - 1 : $year;
        $prevLocations = GembaSchedule::where('year', $prevYear)
            ->where('month', $prevMonth)
            ->pluck('gemba_location_id', 'auditor_id');

        // Template aktif per kategori (K3, Quality, Energi)
        $templatesByCat = InspectionTemplate::active()
            ->orderBy('id')
            ->get()
            ->groupBy('category');

        $allTemplates = InspectionTemplate::active()->orderBy('category')->orderBy('id')->get();

        $createdCount = 0;
        $skippedCount = 0;

        DB::transaction(function () use (
            $request, $year, $month, $overwrite, $locations, $auditors,
            $prevLocations, $templatesByCat, $allTemplates, &$createdCount, &$skippedCount
        ) {
            if ($overwrite) {
                GembaSchedule::where('year', $year)
                    ->where('month', $month)
                    ->where('status', GembaSchedule::STATUS_PENDING)
                    ->delete();
            }

            $existingAuditorIds = GembaSchedule::where('year', $year)
                ->where('month', $month)
                ->pluck('auditor_id')
                ->all();

            $locationLoad = [];
            foreach ($locations as $loc) {
                $locationLoad[$loc->id] = GembaSchedule::where('year', $year)
                    ->where('month', $month)
                    ->where('gemba_location_id', $loc->id)
                    ->count();
            }

            foreach ($auditors as $idx => $auditor) {
                if (in_array($auditor->id, $existingAuditorIds, true)) {
                    continue;
                }

                // Semua gedung aktif dapat digemba oleh semua auditor (tanpa penolakan)
                $eligible = $locations->values();

                // Hindari lokasi bulan lalu jika masih ada pilihan lain
                $prevLocId = isset($prevLocations[$auditor->id]) ? (int) $prevLocations[$auditor->id] : null;
                $preferred = $eligible->filter(fn ($l) => (int) $l->id !== $prevLocId)->values();
                $pool = $preferred->isNotEmpty() ? $preferred : $eligible;

                // Pilih lokasi dengan beban paling sedikit agar seimbang antar gedung
                $chosenLocation = $pool->sortBy(fn ($l) => $locationLoad[$l->id] ?? 0)->first();
                $locationLoad[$chosenLocation->id] = ($locationLoad[$chosenLocation->id] ?? 0) + 1;

                // Tentukan kategori & template secara merata
                $chosenTemplate = $allTemplates->isNotEmpty()
                    ? $allTemplates[$idx % $allTemplates->count()]
                    : null;
                $chosenCategory = $chosenTemplate?->category ?? GembaWalk::CATEGORY_K3;

                if (! $chosenTemplate && isset($templatesByCat[$chosenCategory]) && $templatesByCat[$chosenCategory]->isNotEmpty()) {
                    $chosenTemplate = $templatesByCat[$chosenCategory][$idx % $templatesByCat[$chosenCategory]->count()];
                }

                GembaSchedule::create([
                    'year' => $year,
                    'month' => $month,
                    'auditor_id' => $auditor->id,
                    'gemba_location_id' => $chosenLocation->id,
                    'category' => $chosenCategory,
                    'inspection_template_id' => $chosenTemplate?->id,
                    'status' => GembaSchedule::STATUS_PENDING,
                    'created_by' => $request->user()->id,
                ]);

                $createdCount++;
            }
        });

        $msg = "Berhasil men-generate {$createdCount} jadwal Gemba untuk ".self::MONTH_LABELS[$month]." {$year} (rotasi seimbang ke semua gedung).";
        if ($skippedCount > 0) {
            $msg .= " ({$skippedCount} user dilewati karena tidak memiliki gedung alternatif di luar area PIC/asalnya).";
        }

        return redirect()
            ->route('gemba.schedules.index', ['year' => $year, 'month' => $month])
            ->with('success', $msg);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'auditor_id' => ['required', 'integer', 'exists:users,id'],
            'gemba_location_id' => ['required', 'integer', 'exists:gemba_locations,id'],
            'category' => ['required', Rule::in(array_keys(GembaWalk::CATEGORIES))],
            'inspection_template_id' => ['nullable', 'integer', 'exists:inspection_templates,id'],
        ]);

        $auditor = User::findOrFail($validated['auditor_id']);

        GembaSchedule::updateOrCreate(
            [
                'year' => (int) $validated['year'],
                'month' => (int) $validated['month'],
                'auditor_id' => (int) $validated['auditor_id'],
            ],
            [
                'gemba_location_id' => (int) $validated['gemba_location_id'],
                'category' => $validated['category'],
                'inspection_template_id' => ! empty($validated['inspection_template_id']) ? (int) $validated['inspection_template_id'] : null,
                'created_by' => $request->user()->id,
            ]
        );

        return redirect()
            ->route('gemba.schedules.index', ['year' => $validated['year'], 'month' => $validated['month']])
            ->with('success', "Jadwal Gemba untuk {$auditor->name} berhasil disimpan.");
    }

    public function update(Request $request, GembaSchedule $gembaSchedule): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'gemba_location_id' => ['required', 'integer', 'exists:gemba_locations,id'],
            'category' => ['required', Rule::in(array_keys(GembaWalk::CATEGORIES))],
            'inspection_template_id' => ['nullable', 'integer', 'exists:inspection_templates,id'],
        ]);

        $auditor = $gembaSchedule->auditor;

        $gembaSchedule->update([
            'gemba_location_id' => (int) $validated['gemba_location_id'],
            'category' => $validated['category'],
            'inspection_template_id' => ! empty($validated['inspection_template_id']) ? (int) $validated['inspection_template_id'] : null,
        ]);

        return back()->with('success', "Jadwal Gemba {$auditor->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, GembaSchedule $gembaSchedule): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $gembaSchedule->delete();

        return back()->with('success', 'Jadwal Gemba berhasil dihapus.');
    }

    /**
     * 1-klik "Mulai Gemba" dari jadwal: langsung buat dokumen GembaWalk dan arahkan ke form inspeksi.
     */
    public function start(Request $request, GembaSchedule $gembaSchedule): RedirectResponse
    {
        $user = $request->user();
        if (! $user->isAdmin() && (int) $gembaSchedule->auditor_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat memulai jadwal Gemba milik Anda sendiri.');
        }

        if ($gembaSchedule->gemba_walk_id && $gembaSchedule->gembaWalk) {
            return redirect()->route('gemba.inspect', $gembaSchedule->gemba_walk_id);
        }

        $category = $gembaSchedule->category ?? GembaWalk::CATEGORY_K3;

        $walk = GembaWalk::create([
            'document_number' => GembaWalk::generateDocumentNumber($category),
            'category' => $category,
            'auditor_id' => $gembaSchedule->auditor_id,
            'gemba_location_id' => $gembaSchedule->gemba_location_id,
            'department_id' => $gembaSchedule->auditor?->department_id,
            'inspection_date' => now()->format('Y-m-d'),
            'status' => GembaWalk::STATUS_DRAFT,
            'notes' => 'Dibuat dari Jadwal Gemba '.self::MONTH_LABELS[$gembaSchedule->month].' '.$gembaSchedule->year,
            'created_by' => $user->id,
        ]);

        $gembaSchedule->update([
            'gemba_walk_id' => $walk->id,
            'status' => GembaSchedule::STATUS_COMPLETED,
        ]);

        return redirect()
            ->route('gemba.inspect', $walk)
            ->with('success', "Dokumen {$walk->document_number} berhasil dibuat dari jadwal. Silakan isi checklist pemeriksaan.");
    }

    public function exportPdf(Request $request): Response
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->integer('month', (int) now()->month);
        $this->syncScheduleStatuses($year, $month);

        $schedules = GembaSchedule::where('year', $year)
            ->where('month', $month)
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->with(['auditor.homeLocation:id,name', 'location:id,name', 'template:id,title', 'gembaWalk:id,document_number'])
            ->orderBy('id')
            ->get();

        $locations = GembaLocation::active()->orderBy('name')->get();

        $pdf = Pdf::loadView('gemba.schedules_pdf', [
            'schedules' => $schedules,
            'locations' => $locations,
            'year' => $year,
            'monthLabel' => self::MONTH_LABELS[$month] ?? $month,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Jadwal-Gemba-Walk-{$year}-{$month}.pdf");
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->integer('month', (int) now()->month);
        $this->syncScheduleStatuses($year, $month);

        $schedules = GembaSchedule::where('year', $year)
            ->where('month', $month)
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->with(['auditor.homeLocation:id,name', 'location:id,name', 'template:id,title', 'gembaWalk:id,document_number'])
            ->orderBy('id')
            ->get();

        $locations = GembaLocation::active()->orderBy('name')->get();
        $monthLabel = self::MONTH_LABELS[$month] ?? $month;
        $filename = "Jadwal-Gemba-Walk-{$year}-{$month}.xls";

        return response()->streamDownload(function () use ($schedules, $locations, $year, $monthLabel) {
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
                th, td { border: 1px solid #334155; padding: 6px 8px; }
                th { background: #1e3a8a; color: #ffffff; font-weight: bold; }
            </style></head><body>';
            echo '<h3>JADWAL GEMBA WALK — '.strtoupper($monthLabel).' '.$year.' (PT. BEVANANDA MUSTIKA)</h3>';
            echo '<table><thead><tr><th>No</th><th>Auditor</th><th>Gedung Asal</th><th>Jenis Gemba</th><th>Kriteria Pemeriksaan</th>';
            foreach ($locations as $loc) {
                echo '<th>'.e($loc->name).'</th>';
            }
            echo '<th>Status Gemba</th></tr></thead><tbody>';
            foreach ($schedules as $i => $sc) {
                echo '<tr>';
                echo '<td>'.($i + 1).'</td>';
                echo '<td>'.e($sc->auditor?->name ?? '-').'</td>';
                echo '<td>'.e($sc->auditor?->homeLocation?->name ?? '-').'</td>';
                echo '<td>'.e($sc->category_label).'</td>';
                echo '<td>'.e($sc->template?->title ?? '-').'</td>';
                foreach ($locations as $loc) {
                    echo '<td style="text-align:center; font-weight:bold;">'.((int) $sc->gemba_location_id === (int) $loc->id ? 'V' : '').'</td>';
                }
                echo '<td style="text-align:center;">'.($sc->status === GembaSchedule::STATUS_COMPLETED ? 'TRUE' : 'FALSE').'</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    protected function syncScheduleStatuses(int $year, int $month): void
    {
        $pendingSchedules = GembaSchedule::where('year', $year)
            ->where('month', $month)
            ->where('status', GembaSchedule::STATUS_PENDING)
            ->get();

        foreach ($pendingSchedules as $sc) {
            $walk = GembaWalk::where('auditor_id', $sc->auditor_id)
                ->where('gemba_location_id', $sc->gemba_location_id)
                ->whereYear('inspection_date', $year)
                ->whereMonth('inspection_date', $month)
                ->first();

            if ($walk) {
                $sc->update([
                    'gemba_walk_id' => $walk->id,
                    'status' => GembaSchedule::STATUS_COMPLETED,
                ]);
            }
        }
    }
}
