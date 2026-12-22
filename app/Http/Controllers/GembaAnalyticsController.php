<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\GembaLocation;
use App\Models\GembaWalk;
use App\Models\GembaWalkResult;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GembaAnalyticsController extends Controller
{
    private const SYSTEM_ADMIN_EMAIL = 'admin@bevananda.co.id';

    private const MONTH_LABELS = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    public function index(Request $request): View
    {
        $currentYear = (int) now()->year;
        $years = GembaWalk::query()
            ->selectRaw('DISTINCT '.$this->yearExpression('inspection_date').' as yr')
            ->pluck('yr')
            ->filter()
            ->push($currentYear)
            ->unique()
            ->sortDesc()
            ->values();

        $selectedYear = $request->integer('year', $currentYear);
        $selectedMonth = $request->input('month', 'all');
        $selectedLocation = $request->input('gemba_location_id', '');
        $selectedCategory = $request->input('category', '');

        $initialData = $this->buildAnalyticsData($selectedYear, $selectedMonth, $selectedLocation, $selectedCategory);

        return view('gemba.analytics', [
            'years' => $years,
            'months' => self::MONTH_LABELS,
            'locations' => GembaLocation::active()->orderBy('name')->get(['id', 'name']),
            'categories' => GembaWalk::CATEGORIES,
            'selectedYear' => $selectedYear,
            'selectedMonth' => $selectedMonth,
            'selectedLocation' => $selectedLocation,
            'selectedCategory' => $selectedCategory,
            'initialData' => $initialData,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->input('month', 'all');
        $locationId = $request->input('gemba_location_id', '');
        $category = $request->input('category', '');

        return response()->json($this->buildAnalyticsData($year, $month, $locationId, $category));
    }

    public function exportPdf(Request $request): Response
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->input('month', 'all');
        $locationId = $request->input('gemba_location_id', '');
        $category = $request->input('category', '');
        $data = $this->buildAnalyticsData($year, $month, $locationId, $category);

        $monthLabel = ($month && $month !== 'all' && isset(self::MONTH_LABELS[(int) $month]))
            ? self::MONTH_LABELS[(int) $month]
            : 'Semua Bulan';
        $locationName = $locationId ? (GembaLocation::find((int) $locationId)?->name ?? 'Semua Lokasi') : 'Semua Lokasi';

        $pdf = Pdf::loadView('gemba.analytics_pdf', [
            'data' => $data,
            'year' => $year,
            'monthLabel' => $monthLabel,
            'locationName' => $locationName,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("Statistik-Gemba-Walk-{$year}-".now()->format('Ymd-His').'.pdf');
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $year = $request->integer('year', (int) now()->year);
        $month = $request->input('month', 'all');
        $locationId = $request->input('gemba_location_id', '');
        $category = $request->input('category', '');
        $data = $this->buildAnalyticsData($year, $month, $locationId, $category);

        $monthLabel = ($month && $month !== 'all' && isset(self::MONTH_LABELS[(int) $month]))
            ? self::MONTH_LABELS[(int) $month]
            : 'Semua Bulan';
        $locationName = $locationId ? (GembaLocation::find((int) $locationId)?->name ?? 'Semua Lokasi') : 'Semua Lokasi';
        $filename = "Statistik-Gemba-Walk-{$year}-".now()->format('Ymd-His').'.xls';

        return response()->streamDownload(function () use ($data, $year, $monthLabel, $locationName) {
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>
                table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; margin-bottom: 16px; }
                th, td { border: 1px solid #334155; padding: 6px 8px; }
                th { background: #1e3a8a; color: #ffffff; font-weight: bold; }
            </style></head><body>';
            echo '<h3>STATISTIK GEMBA WALK K3 — PT. BEVANANDA MUSTIKA</h3>';
            echo '<p>Periode: <strong>'.e($monthLabel).' '.e($year).'</strong> | Lokasi: <strong>'.e($locationName).'</strong></p>';

            echo '<h4>1. Ringkasan KPI</h4>';
            echo '<table><thead><tr><th>Jumlah Gemba</th><th>% Gemba (Partisipasi)</th><th>Sudah Gemba</th><th>Belum Gemba</th><th>Total Temuan (NOT OK)</th><th>% Closing</th><th>% Approved</th></tr></thead><tbody><tr>';
            echo '<td>'.$data['kpi']['total_gemba'].'</td>';
            echo '<td>'.$data['kpi']['gemba_percent'].'%</td>';
            echo '<td>'.$data['kpi']['users_done_count'].' user</td>';
            echo '<td>'.$data['kpi']['users_not_done_count'].' user</td>';
            echo '<td>'.$data['kpi']['total_findings'].'</td>';
            echo '<td>'.$data['kpi']['closing_percent'].'%</td>';
            echo '<td>'.$data['kpi']['approved_percent'].'%</td>';
            echo '</tr></tbody></table>';

            echo '<h4>1b. Rekap per Jenis Gemba (K3, Quality, Energi)</h4>';
            echo '<table><thead><tr><th>Jenis Gemba</th><th>Total Gemba</th><th>Temuan NOT OK</th><th>Selesai/Closed</th><th>Approved</th><th>% Closing</th></tr></thead><tbody>';
            foreach ($data['by_category'] as $cat) {
                echo '<tr><td>'.e($cat['label']).'</td><td>'.$cat['total_gemba'].'</td><td>'.$cat['total_findings'].'</td><td>'.$cat['closed_count'].'</td><td>'.$cat['approved_count'].'</td><td>'.$cat['closing_percent'].'%</td></tr>';
            }
            echo '</tbody></table>';

            echo '<h4>2. Status Closing Gemba</h4>';
            echo '<table><thead><tr><th>Status</th><th>Jumlah Temuan</th></tr></thead><tbody>';
            foreach ($data['closing_status']['labels'] as $i => $lbl) {
                echo '<tr><td>'.e($lbl).'</td><td>'.($data['closing_status']['values'][$i] ?? 0).'</td></tr>';
            }
            echo '</tbody></table>';

            echo '<h4>3. Gemba per Departemen</h4>';
            echo '<table><thead><tr><th>Departemen</th><th>Jumlah Gemba</th></tr></thead><tbody>';
            foreach ($data['by_department']['labels'] as $i => $lbl) {
                echo '<tr><td>'.e($lbl).'</td><td>'.($data['by_department']['values'][$i] ?? 0).'</td></tr>';
            }
            echo '</tbody></table>';

            echo '<h4>4. Tren Gemba per Bulan ('.e($year).')</h4>';
            echo '<table><thead><tr><th>Bulan</th><th>Jumlah Gemba</th></tr></thead><tbody>';
            foreach ($data['monthly_trend']['labels'] as $i => $lbl) {
                echo '<tr><td>'.e($lbl).'</td><td>'.($data['monthly_trend']['values'][$i] ?? 0).'</td></tr>';
            }
            echo '</tbody></table>';

            echo '<h4>5. Gemba per User (Sudah vs Belum)</h4>';
            echo '<table><thead><tr><th>Nama User</th><th>Jumlah Gemba</th><th>Status</th></tr></thead><tbody>';
            foreach ($data['by_user']['labels'] as $i => $lbl) {
                $val = $data['by_user']['values'][$i] ?? 0;
                echo '<tr><td>'.e($lbl).'</td><td>'.$val.'</td><td>'.($val > 0 ? 'Sudah Gemba' : 'Belum Gemba').'</td></tr>';
            }
            echo '</tbody></table></body></html>';
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    private function buildAnalyticsData(int $year, string|int|null $month, string|int|null $locationId, ?string $category = null): array
    {
        $monthInt = ($month && $month !== 'all') ? (int) $month : null;
        $locationInt = ($locationId !== null && $locationId !== '') ? (int) $locationId : null;
        $categoryVal = ($category && array_key_exists($category, GembaWalk::CATEGORIES)) ? $category : null;

        // 1. Base query GembaWalk untuk periode, lokasi & kategori terpilih (kecualikan administrator sistem)
        $walkQuery = GembaWalk::query()
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->with(['auditor.department:id,code,name', 'department:id,code,name'])
            ->whereYear('inspection_date', $year);

        if ($monthInt) {
            $walkQuery->whereMonth('inspection_date', $monthInt);
        }
        if ($locationInt) {
            $walkQuery->where('gemba_location_id', $locationInt);
        }
        if ($categoryVal) {
            $walkQuery->where('category', $categoryVal);
        }

        $walks = $walkQuery->get();
        $walkIds = $walks->pluck('id')->all();
        $totalGemba = $walks->count();

        // 2. Gemba per User (Sudah vs Belum melakukan gemba — kecualikan role viewer/reviewer & administrator sistem)
        $activeUsers = User::query()
            ->where('is_active', true)
            ->where('role', '!=', User::ROLE_VIEWER)
            ->where('email', '!=', self::SYSTEM_ADMIN_EMAIL)
            ->with('department:id,code,name')
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'department_id']);

        $countsByAuditor = $walks->groupBy('auditor_id')->map->count();

        $userStats = $activeUsers->map(function (User $u) use ($countsByAuditor) {
            $count = (int) ($countsByAuditor[$u->id] ?? 0);

            return [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role,
                'department' => $u->department ? ($u->department->code . ' - ' . $u->department->name) : '-',
                'count' => $count,
                'done' => $count > 0,
            ];
        })->values();

        $usersDone = $userStats->where('done', true)->sortByDesc('count')->values();
        $usersNotDone = $userStats->where('done', false)->values();
        $allUsersSorted = $usersDone->concat($usersNotDone)->values();
        $totalUsers = $activeUsers->count();
        $gembaPercent = $totalUsers > 0 ? round(($usersDone->count() / $totalUsers) * 100, 1) : 0.0;

        // 3. Gemba per Departemen (prioritas department_id di walk, fallback ke department auditor)
        $deptMap = Department::query()->pluck('name', 'id');
        $deptCodeMap = Department::query()->pluck('code', 'id');
        $deptCounts = [];

        foreach ($walks as $walk) {
            $deptId = $walk->department_id ?: $walk->auditor?->department_id;
            $label = $deptId
                ? (($deptCodeMap[$deptId] ?? '') ? ($deptCodeMap[$deptId] . ' - ' . ($deptMap[$deptId] ?? 'Lainnya')) : ($deptMap[$deptId] ?? 'Lainnya'))
                : 'Tanpa Departemen';
            $deptCounts[$label] = ($deptCounts[$label] ?? 0) + 1;
        }
        arsort($deptCounts);

        // 4. Tren Gemba per Bulan (Jan-Des pada tahun terpilih — termasuk breakdown per jenis)
        $monthlyQuery = GembaWalk::query()
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL))
            ->whereYear('inspection_date', $year);
        if ($locationInt) {
            $monthlyQuery->where('gemba_location_id', $locationInt);
        }
        if ($categoryVal) {
            $monthlyQuery->where('category', $categoryVal);
        }
        $monthlyByCatRaw = (clone $monthlyQuery)
            ->selectRaw($this->monthExpression('inspection_date').' as m, category, COUNT(*) as total')
            ->groupBy('m', 'category')
            ->get();

        $monthlyLabels = [];
        $monthlyValues = [];
        $monthlyK3 = [];
        $monthlyQuality = [];
        $monthlyEnergi = [];
        foreach (self::MONTH_LABELS as $mNum => $mLabel) {
            $monthlyLabels[] = $mLabel;
            $k3Val = (int) ($monthlyByCatRaw->first(fn ($r) => (int) $r->m === $mNum && ($r->category ?? 'k3') === GembaWalk::CATEGORY_K3)?->total ?? 0);
            $qaVal = (int) ($monthlyByCatRaw->first(fn ($r) => (int) $r->m === $mNum && $r->category === GembaWalk::CATEGORY_QUALITY)?->total ?? 0);
            $enVal = (int) ($monthlyByCatRaw->first(fn ($r) => (int) $r->m === $mNum && $r->category === GembaWalk::CATEGORY_ENERGI)?->total ?? 0);
            $monthlyK3[] = $k3Val;
            $monthlyQuality[] = $qaVal;
            $monthlyEnergi[] = $enVal;
            $monthlyValues[] = $k3Val + $qaVal + $enVal;
        }

        // 5. Tren Gemba per Tahun (seluruh tahun)
        $yearlyQuery = GembaWalk::query()
            ->whereHas('auditor', fn ($q) => $q->where('email', '!=', self::SYSTEM_ADMIN_EMAIL));
        if ($locationInt) {
            $yearlyQuery->where('gemba_location_id', $locationInt);
        }
        if ($categoryVal) {
            $yearlyQuery->where('category', $categoryVal);
        }
        $yearlyRaw = $yearlyQuery
            ->selectRaw($this->yearExpression('inspection_date').' as yr, COUNT(*) as total')
            ->groupBy('yr')
            ->orderBy('yr')
            ->pluck('total', 'yr');

        $yearlyLabels = $yearlyRaw->keys()->map(fn ($y) => (string) $y)->values()->all();
        $yearlyValues = $yearlyRaw->values()->map(fn ($v) => (int) $v)->all();

        // 6. Status Closing Gemba (dari temuan NOT OK pada walk periode terpilih)
        $findings = empty($walkIds)
            ? collect()
            : GembaWalkResult::query()
                ->whereIn('gemba_walk_id', $walkIds)
                ->where('result', GembaWalkResult::RESULT_NOT_OK)
                ->get(['id', 'corrective_status']);

        $totalFindings = $findings->count();
        $statusOpen = $findings->where('corrective_status', GembaWalkResult::CORRECTIVE_OPEN)->count();
        $statusInProgress = $findings->where('corrective_status', GembaWalkResult::CORRECTIVE_IN_PROGRESS)->count();
        $statusWaitingApproval = $findings->where('corrective_status', GembaWalkResult::CORRECTIVE_CLOSED)->count();
        $statusApproved = $findings->where('corrective_status', GembaWalkResult::CORRECTIVE_APPROVED)->count();

        // Closing dihitung dari temuan yang sudah selesai (Approved + Menunggu Approval) atau 100% jika nihil temuan?
        // Lebih akurat & transparan: closed_count = approved + closed (Menunggu Approval), dan kita juga tampilkan approved_percent.
        $closedCount = $statusApproved + $statusWaitingApproval;
        $closingPercent = $totalFindings > 0 ? round(($closedCount / $totalFindings) * 100, 1) : 0.0;
        $approvedPercent = $totalFindings > 0 ? round(($statusApproved / $totalFindings) * 100, 1) : 0.0;

        // 7. Ringkasan Perbandingan 3 Jenis Gemba (K3, Quality, Energi)
        $walkCategoryMap = $walks->mapWithKeys(fn ($w) => [$w->id => ($w->category ?? GembaWalk::CATEGORY_K3)]);
        $findingsByWalk = empty($walkIds)
            ? collect()
            : GembaWalkResult::query()
                ->whereIn('gemba_walk_id', $walkIds)
                ->where('result', GembaWalkResult::RESULT_NOT_OK)
                ->get(['gemba_walk_id', 'corrective_status']);

        $byCategory = [];
        foreach (GembaWalk::CATEGORIES as $catKey => $catLabel) {
            $catWalkCount = $walks->filter(fn ($w) => ($w->category ?? GembaWalk::CATEGORY_K3) === $catKey)->count();
            $catFindings = $findingsByWalk->filter(fn ($f) => ($walkCategoryMap[$f->gemba_walk_id] ?? GembaWalk::CATEGORY_K3) === $catKey);
            $catTotalF = $catFindings->count();
            $catClosedF = $catFindings->whereIn('corrective_status', [GembaWalkResult::CORRECTIVE_CLOSED, GembaWalkResult::CORRECTIVE_APPROVED])->count();
            $catApprovedF = $catFindings->where('corrective_status', GembaWalkResult::CORRECTIVE_APPROVED)->count();

            $byCategory[] = [
                'key' => $catKey,
                'label' => $catLabel,
                'total_gemba' => $catWalkCount,
                'total_findings' => $catTotalF,
                'closed_count' => $catClosedF,
                'approved_count' => $catApprovedF,
                'closing_percent' => $catTotalF > 0 ? round(($catClosedF / $catTotalF) * 100, 1) : 0.0,
            ];
        }

        return [
            'kpi' => [
                'total_gemba' => $totalGemba,
                'users_done_count' => $usersDone->count(),
                'users_not_done_count' => $usersNotDone->count(),
                'total_users' => $totalUsers,
                'gemba_percent' => $gembaPercent,
                'total_findings' => $totalFindings,
                'closed_count' => $closedCount,
                'approved_count' => $statusApproved,
                'closing_percent' => $closingPercent,
                'approved_percent' => $approvedPercent,
            ],
            'by_user' => [
                'labels' => $allUsersSorted->pluck('name')->values()->all(),
                'values' => $allUsersSorted->pluck('count')->values()->all(),
                'done_list' => $usersDone->all(),
                'not_done_list' => $usersNotDone->all(),
            ],
            'by_department' => [
                'labels' => array_keys($deptCounts),
                'values' => array_values($deptCounts),
            ],
            'monthly_trend' => [
                'labels' => $monthlyLabels,
                'values' => $monthlyValues,
                'k3' => $monthlyK3,
                'quality' => $monthlyQuality,
                'energi' => $monthlyEnergi,
            ],
            'by_category' => $byCategory,
            'yearly_trend' => [
                'labels' => $yearlyLabels,
                'values' => $yearlyValues,
            ],
            'closing_status' => [
                'labels' => ['Open', 'In Progress', 'Menunggu Approval', 'Approved'],
                'values' => [$statusOpen, $statusInProgress, $statusWaitingApproval, $statusApproved],
            ],
        ];
    }

    /**
     * Ekspresi SQL ekstrak bulan yang kompatibel dengan SQLite maupun MySQL/MariaDB.
     */
    private function monthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', {$column}) AS INTEGER)"
            : "MONTH({$column})";
    }

    /**
     * Ekspresi SQL ekstrak tahun yang kompatibel dengan SQLite maupun MySQL/MariaDB.
     */
    private function yearExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', {$column}) AS INTEGER)"
            : "YEAR({$column})";
    }
}
