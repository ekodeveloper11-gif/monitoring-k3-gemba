<?php

namespace App\Http\Controllers;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Services\SafetyMetricsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(
        protected SafetyMetricsService $safetyMetricsService
    ) {}

    /**
     * Halaman utama Dashboard Analytics & Grafik K3 / Lingkungan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $departments = Department::forCalendar()->orderBy('code')->get();

        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));
        $month = $request->filled('month')
            ? max(1, min(12, $request->integer('month')))
            : null;

        if ($request->has('department_id')) {
            $departmentId = $request->filled('department_id')
                ? $request->integer('department_id')
                : null;
        } elseif ($user->isPic() && $user->department_id) {
            $departmentId = (int) $user->department_id;
        } else {
            $departmentId = null;
        }

        if ($departmentId && ! $departments->contains('id', $departmentId)) {
            $departmentId = null;
        }

        $analyticsData = $this->buildAnalyticsPayload($year, $month, $departmentId, $departments);

        return view('analytics.index', [
            'departments' => $departments,
            'year' => $year,
            'month' => $month,
            'departmentId' => $departmentId,
            'months' => CalendarController::indonesianMonths(),
            'years' => range(now()->year - 3, now()->year + 2),
            'analyticsData' => $analyticsData,
        ]);
    }

    /**
     * Endpoint JSON untuk pembaruan dinamis kartu KPI & seluruh grafik Chart.js.
     */
    public function data(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2020,2099'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ]);

        $departments = Department::forCalendar()->orderBy('code')->get();
        $year = isset($validated['year']) ? (int) $validated['year'] : now()->year;
        $month = isset($validated['month']) ? (int) $validated['month'] : null;
        $departmentId = isset($validated['department_id']) ? (int) $validated['department_id'] : null;

        if ($departmentId && ! $departments->contains('id', $departmentId)) {
            $departmentId = null;
        }

        return response()->json(
            $this->buildAnalyticsPayload($year, $month, $departmentId, $departments)
        );
    }

    /**
     * Agregasi KPI, distribusi status, tren 12 bulan, perbandingan isu departemen,
     * dan tingkat kepatuhan pengisian menggunakan jumlah kejadian nyata dari safety_incidents.
     */
    protected function buildAnalyticsPayload(
        int $year,
        ?int $month,
        ?int $departmentId,
        Collection $activeDepartments
    ): array {
        $scopedDepartments = $departmentId
            ? $activeDepartments->where('id', $departmentId)->values()
            : $activeDepartments->values();

        $scopedDepartmentIds = $scopedDepartments->pluck('id')->all();
        $daysInPeriod = $month
            ? Carbon::createFromDate($year, $month, 1)->daysInMonth
            : Carbon::createFromDate($year, 1, 1)->daysInYear;

        $totalExpectedDays = $daysInPeriod * $scopedDepartments->count();

        // 1A. Agregasi Hari Terisi & Hari OK dari header safety_records
        $recordStatusCounts = empty($scopedDepartmentIds)
            ? collect()
            : SafetyRecord::query()
                ->selectRaw('overall_status, COUNT(*) as total')
                ->whereYear('record_date', $year)
                ->when($month, fn ($q) => $q->whereMonth('record_date', $month))
                ->whereIn('department_id', $scopedDepartmentIds)
                ->groupBy('overall_status')
                ->pluck('total', 'overall_status');

        $okCount = (int) ($recordStatusCounts[SafetyRecord::STATUS_OK] ?? 0);
        $filledDays = (int) $recordStatusCounts->sum();
        $emptyDays = max(0, $totalExpectedDays - $filledDays);

        // 1B. Agregasi Jumlah Kejadian Nyata dari tabel safety_incidents
        $incidentCounts = empty($scopedDepartmentIds)
            ? collect()
            : SafetyIncident::query()
                ->selectRaw('safety_incidents.category, COUNT(*) as total')
                ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
                ->whereYear('safety_records.record_date', $year)
                ->when($month, fn ($q) => $q->whereMonth('safety_records.record_date', $month))
                ->whereIn('safety_records.department_id', $scopedDepartmentIds)
                ->groupBy('safety_incidents.category')
                ->pluck('total', 'category');

        $envCount = (int) ($incidentCounts[SafetyRecord::STATUS_ENV_ISSUE] ?? 0);
        $k3Count = (int) ($incidentCounts[SafetyRecord::STATUS_K3_ISSUE] ?? 0);
        $totalIssues = $envCount + $k3Count;

        $pctOfDays = fn (int $value): float => $totalExpectedDays > 0
            ? round(($value / $totalExpectedDays) * 100, 1)
            : 0.0;

        $donutTotal = $okCount + $envCount + $k3Count + $emptyDays;
        $pctOfDonut = fn (int $value): float => $donutTotal > 0
            ? round(($value / $donutTotal) * 100, 1)
            : 0.0;

        $kpi = [
            'ok' => $okCount,
            'ok_pct' => $pctOfDays($okCount),
            'env_issue' => $envCount,
            'env_issue_pct' => $pctOfDonut($envCount),
            'k3_issue' => $k3Count,
            'k3_issue_pct' => $pctOfDonut($k3Count),
            'total_issues' => $totalIssues,
            'filled' => $filledDays,
            'empty' => $emptyDays,
            'empty_pct' => $pctOfDays($emptyDays),
            'total_expected_days' => $totalExpectedDays,
            'days_in_period' => $daysInPeriod,
            'department_count' => $scopedDepartments->count(),
            'completion_rate' => $pctOfDays($filledDays),
        ];

        // 2. Donut Chart: Distribusi OK (hari), Isu Lingkungan (kejadian), Isu K3 (kejadian), Belum Diisi (hari)
        $donut = [
            'labels' => ['OK / Aman (Hijau)', 'Isu Lingkungan (Oranye)', 'Isu K3 (Merah)', 'Belum Diisi'],
            'units' => ['hari', 'kejadian', 'kejadian', 'hari'],
            'values' => [$okCount, $envCount, $k3Count, $emptyDays],
            'percentages' => [$pctOfDonut($okCount), $pctOfDonut($envCount), $pctOfDonut($k3Count), $pctOfDonut($emptyDays)],
            'colors' => ['#16a34a', '#f97316', '#dc2626', '#cbd5e1'],
        ];

        // 3. Tren 12 Bulan (Jan-Des) pada tahun terpilih (OK dari safety_records, Isu nyata dari safety_incidents)
        $driver = DB::connection()->getDriverName();
        $recordMonthExpr = $driver === 'sqlite'
            ? "CAST(strftime('%m', record_date) AS INTEGER)"
            : 'MONTH(record_date)';
        $joinedMonthExpr = $driver === 'sqlite'
            ? "CAST(strftime('%m', safety_records.record_date) AS INTEGER)"
            : 'MONTH(safety_records.record_date)';

        $monthlyOkRows = empty($scopedDepartmentIds)
            ? collect()
            : SafetyRecord::query()
                ->selectRaw("{$recordMonthExpr} as month_num, COUNT(*) as total")
                ->where('overall_status', SafetyRecord::STATUS_OK)
                ->whereYear('record_date', $year)
                ->whereIn('department_id', $scopedDepartmentIds)
                ->groupByRaw($recordMonthExpr)
                ->pluck('total', 'month_num');

        $monthlyIncidentRows = empty($scopedDepartmentIds)
            ? collect()
            : SafetyIncident::query()
                ->selectRaw("{$joinedMonthExpr} as month_num, safety_incidents.category, COUNT(*) as total")
                ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
                ->whereYear('safety_records.record_date', $year)
                ->whereIn('safety_records.department_id', $scopedDepartmentIds)
                ->groupByRaw("{$joinedMonthExpr}, safety_incidents.category")
                ->get();

        $monthlyIncidentMap = [];
        foreach ($monthlyIncidentRows as $row) {
            $m = (int) $row->month_num;
            $monthlyIncidentMap[$m][$row->category] = (int) $row->total;
        }

        $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $trendOk = [];
        $trendEnv = [];
        $trendK3 = [];

        for ($m = 1; $m <= 12; $m++) {
            $trendOk[] = (int) ($monthlyOkRows[$m] ?? 0);
            $trendEnv[] = $monthlyIncidentMap[$m][SafetyRecord::STATUS_ENV_ISSUE] ?? 0;
            $trendK3[] = $monthlyIncidentMap[$m][SafetyRecord::STATUS_K3_ISSUE] ?? 0;
        }

        $monthlyTrend = [
            'labels' => $shortMonths,
            'ok' => $trendOk,
            'env_issue' => $trendEnv,
            'k3_issue' => $trendK3,
            'selected_month' => $month,
        ];

        // 4 & 5. Perbandingan Isu Nyata per Departemen & Kepatuhan Pengisian per Departemen
        $deptRecordRows = empty($scopedDepartmentIds)
            ? collect()
            : SafetyRecord::query()
                ->selectRaw('department_id, overall_status, COUNT(*) as total')
                ->whereYear('record_date', $year)
                ->when($month, fn ($q) => $q->whereMonth('record_date', $month))
                ->whereIn('department_id', $scopedDepartmentIds)
                ->groupBy('department_id', 'overall_status')
                ->get();

        $deptOkMap = [];
        $deptFilledMap = [];
        foreach ($deptRecordRows as $row) {
            $deptId = (int) $row->department_id;
            $count = (int) $row->total;
            $deptFilledMap[$deptId] = ($deptFilledMap[$deptId] ?? 0) + $count;
            if ($row->overall_status === SafetyRecord::STATUS_OK) {
                $deptOkMap[$deptId] = $count;
            }
        }

        $deptIncidentRows = empty($scopedDepartmentIds)
            ? collect()
            : SafetyIncident::query()
                ->selectRaw('safety_records.department_id, safety_incidents.category, COUNT(*) as total')
                ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
                ->whereYear('safety_records.record_date', $year)
                ->when($month, fn ($q) => $q->whereMonth('safety_records.record_date', $month))
                ->whereIn('safety_records.department_id', $scopedDepartmentIds)
                ->groupBy('safety_records.department_id', 'safety_incidents.category')
                ->get();

        $deptIncidentMap = [];
        foreach ($deptIncidentRows as $row) {
            $deptIncidentMap[(int) $row->department_id][$row->category] = (int) $row->total;
        }

        $departmentItems = $scopedDepartments->map(function (Department $dept) use ($deptOkMap, $deptFilledMap, $deptIncidentMap, $daysInPeriod) {
            $ok = $deptOkMap[$dept->id] ?? 0;
            $filled = $deptFilledMap[$dept->id] ?? 0;
            $env = $deptIncidentMap[$dept->id][SafetyRecord::STATUS_ENV_ISSUE] ?? 0;
            $k3 = $deptIncidentMap[$dept->id][SafetyRecord::STATUS_K3_ISSUE] ?? 0;
            $empty = max(0, $daysInPeriod - $filled);
            $completionRate = $daysInPeriod > 0 ? round(($filled / $daysInPeriod) * 100, 1) : 0.0;

            return [
                'id' => $dept->id,
                'code' => $dept->code,
                'name' => $dept->name,
                'label' => "{$dept->code} — {$dept->name}",
                'ok' => $ok,
                'env_issue' => $env,
                'k3_issue' => $k3,
                'total_issues' => $k3 + $env,
                'filled' => $filled,
                'empty' => $empty,
                'total_days' => $daysInPeriod,
                'completion_rate' => $completionRate,
            ];
        });

        $departmentIssues = $departmentItems
            ->sort(function (array $a, array $b) {
                return [$b['total_issues'], $b['k3_issue'], $b['env_issue'], $a['code']]
                    <=> [$a['total_issues'], $a['k3_issue'], $a['env_issue'], $b['code']];
            })
            ->values()
            ->all();

        $departmentCompliance = $departmentItems
            ->sort(function (array $a, array $b) {
                return [$b['completion_rate'], $b['filled'], $a['code']]
                    <=> [$a['completion_rate'], $a['filled'], $b['code']];
            })
            ->values()
            ->all();

        $monthNames = CalendarController::indonesianMonths();
        $periodLabel = $month
            ? ($monthNames[$month] ?? $month).' '.$year
            : "Tahun {$year} (Semua Bulan)";

        $selectedDept = $departmentId ? $activeDepartments->firstWhere('id', $departmentId) : null;
        $departmentLabel = $selectedDept
            ? "{$selectedDept->code} — {$selectedDept->name}"
            : 'Semua Departemen ('.$activeDepartments->count().' Dept)';

        return [
            'filters' => [
                'year' => $year,
                'month' => $month,
                'department_id' => $departmentId,
                'period_label' => $periodLabel,
                'department_label' => $departmentLabel,
            ],
            'kpi' => $kpi,
            'donut' => $donut,
            'monthly_trend' => $monthlyTrend,
            'department_issues' => $departmentIssues,
            'department_compliance' => $departmentCompliance,
            'k3_metrics' => $this->safetyMetricsService->calculate($year, $month, $departmentId),
            'accident_charts' => $this->buildAccidentChartsPayload($year, $month, $scopedDepartments),
        ];
    }

    /**
     * Agregasi 5 grafik khusus Laporan Kecelakaan Kerja (BM-F-WM-12 R02):
     * 1. Klasifikasi Kecelakaan
     * 2. Kategori Kecelakaan
     * 3. Kecelakaan per Departemen
     * 4. Kecelakaan per Bulan (Jan–Des)
     * 5. Kategori Kecelakaan / Status Kepegawaian
     */
    protected function buildAccidentChartsPayload(int $year, ?int $month, Collection $scopedDepartments): array
    {
        $deptIds = $scopedDepartments->pluck('id')->all();

        $yearReports = empty($deptIds)
            ? collect()
            : AccidentReport::query()
                ->whereYear('incident_date', $year)
                ->whereIn('department_id', $deptIds)
                ->get(['id', 'department_id', 'incident_date', 'accident_classification', 'accident_category', 'employment_status']);

        $periodReports = $month !== null
            ? $yearReports->filter(fn (AccidentReport $r) => (int) $r->incident_date->month === $month)
            : $yearReports;

        // 1. Klasifikasi Kecelakaan
        $workplaceTotal = $periodReports->where('accident_classification', 'workplace_incident')->count();
        $commutingTotal = $periodReports->where('accident_classification', 'commuting_accident')->count();
        $classification = [
            'labels' => ['Workplace Incident', 'Commuting Accident'],
            'values' => [$workplaceTotal, $commutingTotal],
            'colors' => ['#dc2626', '#0ea5e9'],
            'total' => $workplaceTotal + $commutingTotal,
        ];

        // 2. Kategori Kecelakaan (6 kategori resmi)
        $categoryKeys = array_keys(AccidentReport::CATEGORIES);
        $categoryLabels = array_map(fn ($k) => AccidentReport::CATEGORIES[$k]['label'], $categoryKeys);
        $categoryColors = ['#7f1d1d', '#dc2626', '#f97316', '#f59e0b', '#3b82f6', '#8b5cf6'];
        $categoryValues = array_map(
            fn ($k) => $periodReports->where('accident_category', $k)->count(),
            $categoryKeys
        );
        $category = [
            'labels' => $categoryLabels,
            'values' => $categoryValues,
            'colors' => $categoryColors,
        ];

        // 3. Kecelakaan per Departemen (diurutkan dari jumlah terbanyak di atas)
        $byDeptItems = $scopedDepartments->map(function (Department $dept) use ($periodReports) {
            $deptRows = $periodReports->where('department_id', $dept->id);
            $wp = $deptRows->where('accident_classification', 'workplace_incident')->count();
            $cm = $deptRows->where('accident_classification', 'commuting_accident')->count();

            return [
                'code' => $dept->code,
                'label' => "{$dept->code} — {$dept->name}",
                'workplace' => $wp,
                'commuting' => $cm,
                'total' => $wp + $cm,
            ];
        })->sort(fn ($a, $b) => [$b['total'], $b['workplace'], $a['code']] <=> [$a['total'], $a['workplace'], $b['code']])
            ->values();

        $byDepartment = [
            'labels' => $byDeptItems->pluck('label')->all(),
            'workplace' => $byDeptItems->pluck('workplace')->all(),
            'commuting' => $byDeptItems->pluck('commuting')->all(),
            'totals' => $byDeptItems->pluck('total')->all(),
        ];

        // 4. Kecelakaan per Bulan (Jan–Des pada tahun terpilih)
        $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthWorkplace = [];
        $monthCommuting = [];
        for ($m = 1; $m <= 12; $m++) {
            $mRows = $yearReports->filter(fn (AccidentReport $r) => (int) $r->incident_date->month === $m);
            $monthWorkplace[] = $mRows->where('accident_classification', 'workplace_incident')->count();
            $monthCommuting[] = $mRows->where('accident_classification', 'commuting_accident')->count();
        }
        $byMonth = [
            'labels' => $shortMonths,
            'workplace' => $monthWorkplace,
            'commuting' => $monthCommuting,
        ];

        // 5. Kategori Kecelakaan / Status Kepegawaian
        $empMeta = [
            'tetap' => ['label' => 'Karyawan Tetap', 'color' => '#2563eb'],
            'kontrak' => ['label' => 'Karyawan Kontrak', 'color' => '#16a34a'],
            'outsourcing' => ['label' => 'Outsourcing', 'color' => '#f97316'],
            'magang' => ['label' => 'Magang / Harian', 'color' => '#a855f7'],
        ];

        $empDatasets = [];
        foreach ($empMeta as $empCode => $meta) {
            $empDatasets[] = [
                'label' => $meta['label'],
                'color' => $meta['color'],
                'data' => array_map(
                    fn ($catKey) => $periodReports
                        ->where('accident_category', $catKey)
                        ->where('employment_status', $empCode)
                        ->count(),
                    $categoryKeys
                ),
            ];
        }

        // Sertakan seri "Belum Diisi" hanya jika ada laporan lama tanpa status kepegawaian
        $unknownCount = $periodReports->filter(fn ($r) => empty($r->employment_status))->count();
        if ($unknownCount > 0) {
            $empDatasets[] = [
                'label' => 'Belum Diisi',
                'color' => '#94a3b8',
                'data' => array_map(
                    fn ($catKey) => $periodReports
                        ->where('accident_category', $catKey)
                        ->filter(fn ($r) => empty($r->employment_status))
                        ->count(),
                    $categoryKeys
                ),
            ];
        }

        $byEmploymentStatus = [
            'labels' => $categoryLabels,
            'datasets' => $empDatasets,
        ];

        // 6. Tren Kecelakaan Kerja Tahun ke Tahun (Year-over-Year)
        $allYearsReports = empty($deptIds)
            ? collect()
            : AccidentReport::query()
                ->whereIn('department_id', $deptIds)
                ->get(['incident_date', 'accident_classification']);

        $minYear = $allYearsReports->isNotEmpty()
            ? (int) $allYearsReports->min(fn (AccidentReport $r) => (int) $r->incident_date->year)
            : $year;
        $maxYear = max(
            $year,
            $allYearsReports->isNotEmpty()
                ? (int) $allYearsReports->max(fn (AccidentReport $r) => (int) $r->incident_date->year)
                : $year
        );

        $yoyLabels = [];
        $yoyWorkplace = [];
        $yoyCommuting = [];
        $yoyTotals = [];
        for ($y = $minYear; $y <= $maxYear; $y++) {
            $yRows = $allYearsReports->filter(fn (AccidentReport $r) => (int) $r->incident_date->year === $y);
            $wp = $yRows->where('accident_classification', 'workplace_incident')->count();
            $cm = $yRows->where('accident_classification', 'commuting_accident')->count();
            $yoyLabels[] = (string) $y;
            $yoyWorkplace[] = $wp;
            $yoyCommuting[] = $cm;
            $yoyTotals[] = $wp + $cm;
        }

        $byYear = [
            'labels' => $yoyLabels,
            'workplace' => $yoyWorkplace,
            'commuting' => $yoyCommuting,
            'totals' => $yoyTotals,
        ];

        return [
            'classification' => $classification,
            'category' => $category,
            'by_department' => $byDepartment,
            'by_month' => $byMonth,
            'by_employment_status' => $byEmploymentStatus,
            'by_year' => $byYear,
        ];
    }
}
