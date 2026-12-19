<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccidentReportRequest;
use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Services\SafetyNotificationDispatcher;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccidentReportController extends Controller
{
    public function __construct(
        protected SafetyNotificationDispatcher $notificationDispatcher
    ) {}

    /**
     * Daftar Laporan Kecelakaan Kerja (BM-F-WM-12 R02) dengan filter lengkap.
     */
    public function index(Request $request): View
    {
        $departments = Department::orderBy('code')->get();
        $months = CalendarController::indonesianMonths();
        $years = range(now()->year - 3, now()->year + 2);

        $query = AccidentReport::query()
            ->with(['department', 'creator', 'safetyIncident']);

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('month')) {
            $query->whereMonth('incident_date', $request->integer('month'));
        }

        if ($request->filled('year')) {
            $query->whereYear('incident_date', $request->integer('year'));
        }

        if ($request->filled('accident_classification') && array_key_exists($request->string('accident_classification')->toString(), AccidentReport::CLASSIFICATIONS)) {
            $query->where('accident_classification', $request->string('accident_classification')->toString());
        }

        if ($request->filled('accident_category') && array_key_exists($request->string('accident_category')->toString(), AccidentReport::CATEGORIES)) {
            $query->where('accident_category', $request->string('accident_category')->toString());
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('report_number', 'like', "%{$search}%")
                    ->orWhere('victim_name', 'like', "%{$search}%")
                    ->orWhere('area_location', 'like', "%{$search}%")
                    ->orWhere('chronology_and_root_cause', 'like', "%{$search}%")
                    ->orWhere('reporter_name', 'like', "%{$search}%");
            });
        }

        $totalReports = (clone $query)->count();
        $workplaceCount = (clone $query)->where('accident_classification', 'workplace_incident')->count();
        $commutingCount = (clone $query)->where('accident_classification', 'commuting_accident')->count();
        $severeCount = (clone $query)->whereIn('accident_category', ['fatality', 'lti'])->count();

        $reports = $query
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('accident_reports.index', [
            'reports' => $reports,
            'departments' => $departments,
            'months' => $months,
            'years' => $years,
            'classifications' => AccidentReport::CLASSIFICATIONS,
            'categories' => AccidentReport::CATEGORIES,
            'stats' => [
                'total' => $totalReports,
                'workplace' => $workplaceCount,
                'commuting' => $commutingCount,
                'severe' => $severeCount,
            ],
        ]);
    }

    /**
     * Form pembuatan Laporan Kecelakaan Kerja baru (A–G).
     */
    public function create(Request $request): View
    {
        $user = $request->user();
        $departments = $user->isPic() && $user->department_id
            ? Department::where('id', $user->department_id)->get()
            : Department::active()->orderBy('code')->get();

        // Opsional: prefill otomatis apabila dibuka dari kejadian K3 di Kalender
        $linkedIncident = null;
        if ($request->filled('safety_incident_id')) {
            $candidate = SafetyIncident::with('safetyRecord.department')->find($request->integer('safety_incident_id'));
            if ($candidate && $user->canEditDepartment($candidate->safetyRecord?->department_id)) {
                $linkedIncident = $candidate;
            }
        }

        $recentIncidents = SafetyIncident::query()
            ->with('safetyRecord.department')
            ->where('category', SafetyRecord::STATUS_K3_ISSUE)
            ->when($user->isPic() && $user->department_id, function ($q) use ($user) {
                $q->whereHas('safetyRecord', fn ($rq) => $rq->where('department_id', $user->department_id));
            })
            ->latest('id')
            ->limit(30)
            ->get();

        return view('accident_reports.create', [
            'report' => new AccidentReport([
                'report_number' => AccidentReport::generateReportNumber(),
                'safety_incident_id' => $linkedIncident?->id,
                'accident_classification' => 'workplace_incident',
                'accident_category' => $linkedIncident?->k3_category ?: 'nearmiss',
                'victim_gender' => 'laki_laki',
                'department_id' => $linkedIncident?->safetyRecord?->department_id ?: ($user->department_id ?: $departments->first()?->id),
                'area_location' => $linkedIncident?->location ?: '',
                'incident_date' => $linkedIncident?->safetyRecord?->record_date?->format('Y-m-d') ?: now()->format('Y-m-d'),
                'incident_time' => $linkedIncident?->formatted_time ?: now()->format('H:i'),
                'using_ppe' => true,
                'chronology_and_root_cause' => $linkedIncident?->notes ?: '',
                'report_city' => 'Cikarang',
                'report_date' => now()->format('Y-m-d'),
                'reporter_name' => $user->name,
            ]),
            'departments' => $departments,
            'recentIncidents' => $recentIncidents,
            'classifications' => AccidentReport::CLASSIFICATIONS,
            'categories' => AccidentReport::CATEGORIES,
            'genders' => AccidentReport::GENDERS,
            'employmentStatuses' => AccidentReport::EMPLOYMENT_STATUSES,
            'shifts' => AccidentReport::SHIFTS,
            'lostTimeUnits' => AccidentReport::LOST_TIME_UNITS,
            'p2k3Contacts' => AccidentReport::P2K3_CONTACTS,
        ]);
    }

    /**
     * Simpan Laporan Kecelakaan Kerja baru.
     */
    public function store(AccidentReportRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $incidentDate = Carbon::parse($data['incident_date']);
        $data['report_number'] = ! empty($data['report_number'])
            ? trim($data['report_number'])
            : AccidentReport::generateReportNumber($incidentDate);

        $uploadedPaths = $this->storeUploadedPhotos($request, (int) $data['department_id'], $incidentDate);

        $data['photo_paths'] = $uploadedPaths;
        $data['photo_path'] = $uploadedPaths[0] ?? null;

        unset($data['photo'], $data['photos'], $data['existing_photos'], $data['remove_photo']);
        $data['created_by'] = $user->id;
        $data['updated_by'] = $user->id;

        $report = AccidentReport::create($data);

        // Kirim notifikasi otomatis ke WhatsApp, Email, dan In-App (data lengkap beserta foto)
        $notifiedCount = $this->notificationDispatcher->dispatchForAccidentReport($report, $user);

        $message = "Laporan Kecelakaan Kerja {$report->report_number} berhasil disimpan.";
        if ($notifiedCount > 0) {
            $message .= " Notifikasi otomatis dikirim ke {$notifiedCount} penerima.";
        }

        return redirect()
            ->route('accident-reports.show', $report)
            ->with('success', $message);
    }

    /**
     * Halaman detail Laporan Kecelakaan Kerja.
     */
    public function show(AccidentReport $accidentReport): View
    {
        $accidentReport->load(['department', 'creator', 'updater', 'safetyIncident.safetyRecord']);

        return view('accident_reports.show', [
            'report' => $accidentReport,
            'classifications' => AccidentReport::CLASSIFICATIONS,
            'categories' => AccidentReport::CATEGORIES,
            'p2k3Contacts' => AccidentReport::P2K3_CONTACTS,
        ]);
    }

    /**
     * Form edit Laporan Kecelakaan Kerja.
     */
    public function edit(Request $request, AccidentReport $accidentReport): View
    {
        $user = $request->user();
        abort_unless($user->canEditDepartment($accidentReport->department_id), 403, 'Anda tidak memiliki hak mengedit laporan departemen ini.');

        $departments = $user->isPic() && $user->department_id
            ? Department::where('id', $user->department_id)->get()
            : Department::active()->orderBy('code')->get();

        $recentIncidents = SafetyIncident::query()
            ->with('safetyRecord.department')
            ->where('category', SafetyRecord::STATUS_K3_ISSUE)
            ->when($user->isPic() && $user->department_id, function ($q) use ($user) {
                $q->whereHas('safetyRecord', fn ($rq) => $rq->where('department_id', $user->department_id));
            })
            ->latest('id')
            ->limit(30)
            ->get();

        return view('accident_reports.edit', [
            'report' => $accidentReport,
            'departments' => $departments,
            'recentIncidents' => $recentIncidents,
            'classifications' => AccidentReport::CLASSIFICATIONS,
            'categories' => AccidentReport::CATEGORIES,
            'genders' => AccidentReport::GENDERS,
            'employmentStatuses' => AccidentReport::EMPLOYMENT_STATUSES,
            'shifts' => AccidentReport::SHIFTS,
            'lostTimeUnits' => AccidentReport::LOST_TIME_UNITS,
            'p2k3Contacts' => AccidentReport::P2K3_CONTACTS,
        ]);
    }

    /**
     * Perbarui Laporan Kecelakaan Kerja.
     */
    public function update(AccidentReportRequest $request, AccidentReport $accidentReport): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $oldPaths = $accidentReport->all_photo_paths;

        // Tentukan foto lama yang dipertahankan (bisa hapus per foto dari UI)
        if ($request->has('existing_photos')) {
            $requestedKeep = array_values(array_filter((array) $request->input('existing_photos', [])));
            $keptPaths = array_values(array_intersect($oldPaths, $requestedKeep));
        } elseif ($request->boolean('remove_photo')) {
            $keptPaths = [];
        } else {
            $keptPaths = $oldPaths;
        }

        // Hapus foto lama yang dibuang dari storage
        $removedPaths = array_diff($oldPaths, $keptPaths);
        foreach ($removedPaths as $removed) {
            if (Storage::disk('public')->exists($removed)) {
                Storage::disk('public')->delete($removed);
            }
        }

        $newPaths = $this->storeUploadedPhotos($request, (int) $data['department_id'], Carbon::parse($data['incident_date']));
        $finalPaths = array_values(array_merge($keptPaths, $newPaths));

        $data['photo_paths'] = $finalPaths;
        $data['photo_path'] = $finalPaths[0] ?? null;

        if (empty($data['report_number'])) {
            $data['report_number'] = $accidentReport->report_number;
        }

        unset($data['photo'], $data['photos'], $data['existing_photos'], $data['remove_photo']);
        $data['updated_by'] = $user->id;

        $accidentReport->update($data);

        return redirect()
            ->route('accident-reports.show', $accidentReport)
            ->with('success', "Laporan Kecelakaan Kerja {$accidentReport->report_number} berhasil diperbarui.");
    }

    /**
     * Hapus Laporan Kecelakaan Kerja.
     */
    public function destroy(Request $request, AccidentReport $accidentReport): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->canEditDepartment($accidentReport->department_id), 403, 'Anda tidak memiliki hak menghapus laporan departemen ini.');

        foreach ($accidentReport->all_photo_paths as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $number = $accidentReport->report_number;
        $accidentReport->delete();

        return redirect()
            ->route('accident-reports.index')
            ->with('success', "Laporan Kecelakaan Kerja {$number} berhasil dihapus.");
    }

    /**
     * Cetak / Export PDF resmi format BM-F-WM-12 R02 (PT. Bevananda Mustika).
     */
    public function print(Request $request, AccidentReport $accidentReport): Response
    {
        $accidentReport->load(['department', 'creator', 'safetyIncident']);

        $photoDataUris = [];
        foreach ($accidentReport->all_photo_paths as $path) {
            if (Storage::disk('public')->exists($path)) {
                $fullPath = Storage::disk('public')->path($path);
                if (is_file($fullPath) && filesize($fullPath) <= 5 * 1024 * 1024) {
                    $mime = mime_content_type($fullPath) ?: 'image/jpeg';
                    $photoDataUris[] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($fullPath));
                }
            }
        }

        $pdf = Pdf::loadView('accident_reports.print_pdf', [
            'report' => $accidentReport,
            'classifications' => AccidentReport::CLASSIFICATIONS,
            'categories' => AccidentReport::CATEGORIES,
            'p2k3Contacts' => AccidentReport::P2K3_CONTACTS,
            'photoDataUris' => $photoDataUris,
        ])->setPaper('a4', 'portrait');

        $safeFileName = 'BM-F-WM-12_'.preg_replace('/[^A-Za-z0-9\-]/', '-', $accidentReport->report_number).'.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($safeFileName);
        }

        return $pdf->stream($safeFileName);
    }

    /**
     * Simpan seluruh foto yang diunggah (`photos[]` maupun single `photo`) ke disk public.
     *
     * @return array<int, string>
     */
    protected function storeUploadedPhotos(AccidentReportRequest $request, int $departmentId, Carbon $incidentDate): array
    {
        $files = [];
        if ($request->hasFile('photos')) {
            $files = array_merge($files, (array) $request->file('photos'));
        }
        if ($request->hasFile('photo')) {
            $files[] = $request->file('photo');
        }

        $stored = [];
        foreach ($files as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf(
                'lkk-dept%d_%s_%s.%s',
                $departmentId,
                $incidentDate->format('Ymd'),
                Str::lower(Str::random(10)),
                $ext
            );
            $stored[] = $file->storeAs('accident_photos', $filename, 'public');
        }

        return $stored;
    }
}
