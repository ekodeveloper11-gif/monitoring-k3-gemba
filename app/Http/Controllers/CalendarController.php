<?php

namespace App\Http\Controllers;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\SafetyRecordLog;
use App\Models\SafetyStatus;
use App\Services\AutoOkStatusService;
use App\Services\SafetyMetricsService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __construct(
        protected SafetyMetricsService $safetyMetricsService,
        protected AutoOkStatusService $autoOkStatusService
    ) {}

    /**
     * Halaman utama Safety & Environmental Cross Calendar.
     */
    public function index(Request $request): View
    {
        $this->autoOkStatusService->runIfDueToday();
        $user = $request->user();
        $departments = Department::forCalendar()->orderBy('code')->get();

        $rawDept = strtolower((string) ($request->query('department_id') ?? $request->query('department') ?? ''));
        $isAllMode = $rawDept === 'all';

        $selectedDepartment = null;
        if (! $isAllMode) {
            // Default departemen: parameter request (department_id / department) -> departemen user -> departemen pertama
            $defaultDepartmentId = $request->integer('department_id')
                ?: ($request->integer('department') ?: ($user->department_id ?: $departments->first()?->id));

            $selectedDepartment = $departments->firstWhere('id', $defaultDepartmentId)
                ?? $departments->first();
        }

        $rawMonth = strtolower((string) $request->query('month', ''));
        $isAllMonth = $rawMonth === 'all';
        $month = $isAllMonth ? null : max(1, min(12, $request->integer('month') ?: now()->month));
        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));
        $highlightDate = $request->query('highlight_date');

        $canEdit = (! $isAllMode && ! $isAllMonth && $selectedDepartment)
            ? $user->canEditDepartment($selectedDepartment->id)
            : false;

        $yearlyMonthsData = [];
        if ($isAllMonth) {
            $yearlyPayload = $this->buildYearlyCalendarPayload(
                $isAllMode ? null : $selectedDepartment?->id,
                $departments,
                $year
            );
            $calendarData = $yearlyPayload['calendar'];
            $yearlyMonthsData = $yearlyPayload['months'];
        } elseif ($isAllMode) {
            $calendarData = $this->buildAllCalendarPayload($departments, $year, $month);
        } else {
            $calendarData = $selectedDepartment
                ? $this->buildCalendarPayload($selectedDepartment->id, $year, $month)
                : $this->emptyCalendarPayload($year, $month);
        }

        $daysWithoutLti = $this->safetyMetricsService->calculateDaysWithoutLti(
            $isAllMode ? null : $selectedDepartment?->id
        );

        $safetyStatuses = SafetyStatus::active()->get();

        // Ringkasan lintas departemen bulan/tahun ini (untuk referensi cepat Manajemen / Admin)
        $deptMonthlySummary = $this->buildAllDepartmentsSummary($departments, $year, $month);

        $months = $this->indonesianMonths();
        $years = range(now()->year - 3, now()->year + 2);

        return view('calendar.index', [
            'departments' => $departments,
            'selectedDepartment' => $selectedDepartment,
            'isAllMode' => $isAllMode,
            'isAllMonth' => $isAllMonth,
            'month' => $month,
            'year' => $year,
            'months' => $months,
            'years' => $years,
            'canEdit' => $canEdit,
            'highlightDate' => $highlightDate,
            'calendarData' => $calendarData,
            'yearlyMonthsData' => $yearlyMonthsData,
            'daysWithoutLti' => $daysWithoutLti,
            'safetyStatuses' => $safetyStatuses,
            'k3Categories' => SafetyIncident::K3_CATEGORIES,
            'deptMonthlySummary' => $deptMonthlySummary,
        ]);
    }

    /**
     * Endpoint JSON untuk refresh data kalender & KPI secara real-time.
     */
    public function data(Request $request): JsonResponse
    {
        $rawDept = strtolower((string) ($request->query('department_id') ?? $request->query('department') ?? ''));

        $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2020,2099'],
        ]);

        $month = $request->integer('month');
        $year = $request->integer('year');

        if ($rawDept === 'all') {
            $departments = Department::forCalendar()->orderBy('code')->get();
            $payload = $this->buildAllCalendarPayload($departments, $year, $month);
            $payload['can_edit'] = false;
            $payload['days_without_lti'] = $this->safetyMetricsService->calculateDaysWithoutLti(null);

            return response()->json($payload);
        }

        $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ]);

        $departmentId = $request->integer('department_id');
        $payload = $this->buildCalendarPayload($departmentId, $year, $month);
        $payload['can_edit'] = $request->user()->canEditDepartment($departmentId);
        $payload['days_without_lti'] = $this->safetyMetricsService->calculateDaysWithoutLti($departmentId);

        return response()->json($payload);
    }

    /**
     * Mode Cetak / Export PDF 1 Halaman A4 Landscape (mendukung ALL maupun per departemen).
     */
    public function print(Request $request): View
    {
        $departments = Department::forCalendar()->orderBy('code')->get();
        $rawDept = strtolower((string) ($request->query('department') ?? $request->query('department_id') ?? 'all'));
        $isAllMode = $rawDept === '' || $rawDept === 'all';

        $selectedDepartment = null;
        if (! $isAllMode && is_numeric($rawDept)) {
            $selectedDepartment = $departments->firstWhere('id', (int) $rawDept);
            if (! $selectedDepartment) {
                $isAllMode = true;
            }
        }

        $month = max(1, min(12, $request->integer('month') ?: now()->month));
        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));
        $months = $this->indonesianMonths();

        $calendarData = $isAllMode
            ? $this->buildAllCalendarPayload($departments, $year, $month)
            : $this->buildCalendarPayload($selectedDepartment->id, $year, $month);

        // Daftar temuan Merah & Oranye bulan ini untuk tabel ringkas
        $findingsQuery = SafetyIncident::query()
            ->select('safety_incidents.*')
            ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
            ->with(['safetyRecord.department:id,code,name', 'creator:id,name'])
            ->whereYear('safety_records.record_date', $year)
            ->whereMonth('safety_records.record_date', $month)
            ->orderBy('safety_records.record_date')
            ->orderBy('safety_incidents.incident_time');

        if (! $isAllMode && $selectedDepartment) {
            $findingsQuery->where('safety_records.department_id', $selectedDepartment->id);
        }

        $monthlyFindings = $findingsQuery->get();
        $daysWithoutLti = $this->safetyMetricsService->calculateDaysWithoutLti(
            $isAllMode ? null : $selectedDepartment?->id
        );

        return view('calendar.print', [
            'isAllMode' => $isAllMode,
            'selectedDepartment' => $selectedDepartment,
            'departmentsCount' => $departments->count(),
            'month' => $month,
            'year' => $year,
            'monthName' => $months[$month] ?? (string) $month,
            'calendarData' => $calendarData,
            'daysWithoutLti' => $daysWithoutLti,
            'monthlyFindings' => $monthlyFindings,
            'printedAt' => now()->translatedFormat('d F Y H:i').' WIB',
        ]);
    }

    /**
     * Mode Layar TV / Full-Screen Dashboard (Kiosk Mode — Kalender Gabungan ALL).
     */
    public function tv(Request $request): View
    {
        $month = max(1, min(12, $request->integer('month') ?: now()->month));
        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));

        $payload = $this->buildTvPayload($year, $month);
        $isPublicRoute = $request->routeIs('tv');
        $isLoggedIn = auth()->check();

        return view('calendar.tv', [
            'initialPayload' => $payload,
            'month' => $month,
            'year' => $year,
            'tvDataUrl' => route($isPublicRoute ? 'tv.data' : 'calendar.tv.data', ['month' => $month, 'year' => $year]),
            'exitUrl' => $isLoggedIn
                ? route('calendar.index', ['department_id' => 'all', 'month' => $month, 'year' => $year])
                : route('login'),
        ]);
    }

    /**
     * Endpoint JSON untuk Auto-Refresh Mode TV setiap 60 detik.
     */
    public function tvData(Request $request): JsonResponse
    {
        $this->autoOkStatusService->runIfDueToday();
        $month = max(1, min(12, $request->integer('month') ?: now()->month));
        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));

        return response()->json($this->buildTvPayload($year, $month));
    }

    /**
     * Halaman Rekap Log Temuan — menampilkan 1 baris per kejadian (safety_incidents).
     */
    public function findings(Request $request): View
    {
        $departments = Department::orderBy('code')->get();
        $months = $this->indonesianMonths();
        $years = range(now()->year - 3, now()->year + 2);

        $query = SafetyIncident::query()
            ->select('safety_incidents.*')
            ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
            ->with(['safetyRecord.department', 'creator', 'updater']);

        if ($request->filled('department_id')) {
            $query->where('safety_records.department_id', $request->integer('department_id'));
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), SafetyRecord::ISSUE_STATUSES, true)) {
            $query->where('safety_incidents.category', $request->string('status')->toString());
        }

        if ($request->filled('k3_category') && array_key_exists($request->string('k3_category')->toString(), SafetyIncident::K3_CATEGORIES)) {
            $query->where('safety_incidents.k3_category', $request->string('k3_category')->toString());
        }

        if ($request->filled('month')) {
            $query->whereMonth('safety_records.record_date', $request->integer('month'));
        }

        if ($request->filled('year')) {
            $query->whereYear('safety_records.record_date', $request->integer('year'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('safety_incidents.notes', 'like', "%{$search}%")
                    ->orWhere('safety_incidents.location', 'like', "%{$search}%")
                    ->orWhereHas('safetyRecord.department', fn ($dq) => $dq->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $totalEnv = (clone $query)->where('safety_incidents.category', SafetyRecord::STATUS_ENV_ISSUE)->count();
        $totalK3 = (clone $query)->where('safety_incidents.category', SafetyRecord::STATUS_K3_ISSUE)->count();

        $perPage = in_array($request->integer('per_page'), [10, 15, 25, 50], true)
            ? $request->integer('per_page')
            : 10;

        $findings = $query
            ->orderByDesc('safety_records.record_date')
            ->orderByDesc('safety_incidents.incident_time')
            ->orderByDesc('safety_incidents.id')
            ->paginate($perPage)
            ->withQueryString();

        return view('findings.index', [
            'findings' => $findings,
            'perPage' => $perPage,
            'departments' => $departments,
            'months' => $months,
            'years' => $years,
            'k3Categories' => SafetyIncident::K3_CATEGORIES,
            'totalEnv' => $totalEnv,
            'totalK3' => $totalK3,
        ]);
    }

    /**
     * Halaman Audit Trail perubahan status K3 & Lingkungan (untuk Admin / MR).
     */
    public function auditLogs(Request $request): View
    {
        $departments = Department::orderBy('code')->get();

        $query = SafetyRecordLog::query()
            ->with(['department', 'user'])
            ->orderByDesc('created_at');

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->integer('department_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', $request->string('action')->toString());
        }

        if ($request->filled('date_from')) {
            $query->whereDate('record_date', '>=', $request->string('date_from')->toString());
        }

        if ($request->filled('date_to')) {
            $query->whereDate('record_date', '<=', $request->string('date_to')->toString());
        }

        $logs = $query->paginate(25)->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'departments' => $departments,
        ]);
    }

    /**
     * Susun data grid kalender + statistik KPI bulanan (mendukung multi-kejadian per tanggal).
     */
    public function buildCalendarPayload(int $departmentId, int $year, int $month): array
    {
        $firstDay = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startDayOfWeek = $firstDay->dayOfWeek; // 0 (Min) .. 6 (Sab)

        $records = SafetyRecord::query()
            ->with(['creator:id,name', 'updater:id,name', 'incidents.creator:id,name', 'incidents.updater:id,name'])
            ->where('department_id', $departmentId)
            ->forMonth($year, $month)
            ->get()
            ->keyBy(fn (SafetyRecord $r) => $r->record_date->format('Y-m-d'));

        $accidentReportsByDate = $this->getMonthlyAccidentReportsByDate([$departmentId], $year, $month);

        $days = [];
        $okDays = 0;
        $envDays = 0;
        $k3Days = 0;
        $emptyDays = 0;
        $envIncidentsTotal = 0;
        $k3IncidentsTotal = 0;
        $todayStr = now()->format('Y-m-d');

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::createFromDate($year, $month, $day);
            $dateStr = $date->format('Y-m-d');
            /** @var SafetyRecord|null $record */
            $record = $records->get($dateStr);

            if ($record) {
                match ($record->overall_status) {
                    SafetyRecord::STATUS_OK => $okDays++,
                    SafetyRecord::STATUS_ENV_ISSUE => $envDays++,
                    SafetyRecord::STATUS_K3_ISSUE => $k3Days++,
                    default => $emptyDays++,
                };

                foreach ($record->incidents as $incident) {
                    if ($incident->category === SafetyRecord::STATUS_K3_ISSUE) {
                        $k3IncidentsTotal++;
                    } elseif ($incident->category === SafetyRecord::STATUS_ENV_ISSUE) {
                        $envIncidentsTotal++;
                    }
                }
            } else {
                $emptyDays++;
            }

            $days[] = [
                'day' => $day,
                'date' => $dateStr,
                'formatted_date' => $date->translatedFormat('l, d F Y'),
                'is_today' => $dateStr === $todayStr,
                'is_weekend' => $date->isWeekend(),
                'is_future' => $date->isFuture(),
                'record' => $record ? self::formatRecord($record) : null,
                'accident_reports' => $accidentReportsByDate[$dateStr] ?? [],
            ];
        }

        $filledDays = $daysInMonth - $emptyDays;

        $kpi = [
            'total_days' => $daysInMonth,
            'ok' => $okDays,
            'ok_pct' => $daysInMonth > 0 ? round(($okDays / $daysInMonth) * 100, 1) : 0,
            // Jumlah kejadian nyata dari safety_incidents
            'env_issue' => $envIncidentsTotal,
            'env_issue_days' => $envDays,
            'env_issue_pct' => $daysInMonth > 0 ? round(($envDays / $daysInMonth) * 100, 1) : 0,
            'k3_issue' => $k3IncidentsTotal,
            'k3_issue_days' => $k3Days,
            'k3_issue_pct' => $daysInMonth > 0 ? round(($k3Days / $daysInMonth) * 100, 1) : 0,
            'empty' => $emptyDays,
            'empty_pct' => $daysInMonth > 0 ? round(($emptyDays / $daysInMonth) * 100, 1) : 0,
            'filled' => $filledDays,
            'filled_pct' => $daysInMonth > 0 ? round(($filledDays / $daysInMonth) * 100, 1) : 0,
        ];

        return [
            'is_all_mode' => false,
            'department_id' => $departmentId,
            'year' => $year,
            'month' => $month,
            'month_name' => $this->indonesianMonths()[$month] ?? $firstDay->translatedFormat('F'),
            'days_in_month' => $daysInMonth,
            'start_day_of_week' => $startDayOfWeek,
            'days' => $days,
            'kpi' => $kpi,
        ];
    }

    /**
     * Susun payload Kalender Gabungan (ALL — Semua Departemen aktif).
     */
    public function buildAllCalendarPayload(Collection $departments, int $year, int $month): array
    {
        $firstDay = Carbon::createFromDate($year, $month, 1);
        $daysInMonth = $firstDay->daysInMonth;
        $startDayOfWeek = $firstDay->dayOfWeek;
        $totalDepartments = $departments->count();
        $deptIds = $departments->pluck('id')->all();

        $records = empty($deptIds)
            ? collect()
            : SafetyRecord::query()
                ->with([
                    'department:id,code,name',
                    'creator:id,name',
                    'updater:id,name',
                    'incidents.creator:id,name',
                    'incidents.updater:id,name',
                ])
                ->whereIn('department_id', $deptIds)
                ->forMonth($year, $month)
                ->get()
                ->groupBy(fn (SafetyRecord $r) => $r->record_date->format('Y-m-d'));

        $accidentReportsByDate = $this->getMonthlyAccidentReportsByDate($deptIds, $year, $month);

        $days = [];
        $okDays = 0;
        $envDays = 0;
        $k3Days = 0;
        $emptyDays = 0;
        $envIncidentsTotal = 0;
        $k3IncidentsTotal = 0;
        $filledSlots = 0;
        $todayStr = now()->format('Y-m-d');

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::createFromDate($year, $month, $day);
            $dateStr = $date->format('Y-m-d');
            /** @var Collection<int, SafetyRecord> $dayRecords */
            $dayRecords = $records->get($dateStr, collect());
            $reportedCount = $dayRecords->count();
            $filledSlots += $reportedCount;

            $overallStatus = null;
            $dayIncidents = [];
            $hasPhoto = false;
            $k3Count = 0;
            $envCount = 0;

            if ($reportedCount > 0) {
                $hasK3 = $dayRecords->contains('overall_status', SafetyRecord::STATUS_K3_ISSUE);
                $hasEnv = $dayRecords->contains('overall_status', SafetyRecord::STATUS_ENV_ISSUE);

                if ($hasK3) {
                    $overallStatus = SafetyRecord::STATUS_K3_ISSUE;
                    $k3Days++;
                } elseif ($hasEnv) {
                    $overallStatus = SafetyRecord::STATUS_ENV_ISSUE;
                    $envDays++;
                } else {
                    $overallStatus = SafetyRecord::STATUS_OK;
                    $okDays++;
                }

                foreach ($dayRecords as $rec) {
                    if (! empty($rec->photo_path)) {
                        $hasPhoto = true;
                    }
                    foreach ($rec->incidents as $inc) {
                        if ($inc->category === SafetyRecord::STATUS_K3_ISSUE) {
                            $k3Count++;
                            $k3IncidentsTotal++;
                        } elseif ($inc->category === SafetyRecord::STATUS_ENV_ISSUE) {
                            $envCount++;
                            $envIncidentsTotal++;
                        }
                        if (! empty($inc->photo_path)) {
                            $hasPhoto = true;
                        }
                        $formatted = self::formatIncident($inc);
                        $formatted['department_code'] = $rec->department?->code;
                        $formatted['department_name'] = $rec->department?->name;
                        $dayIncidents[] = $formatted;
                    }
                }
            } else {
                $emptyDays++;
            }

            $statusLabel = match ($overallStatus) {
                SafetyRecord::STATUS_OK => 'Hijau - OK / Aman',
                SafetyRecord::STATUS_ENV_ISSUE => 'Oranye - Isu Lingkungan',
                SafetyRecord::STATUS_K3_ISSUE => 'Merah - Isu K3',
                default => 'Belum Diisi',
            };

            $days[] = [
                'day' => $day,
                'date' => $dateStr,
                'formatted_date' => $date->translatedFormat('l, d F Y'),
                'is_today' => $dateStr === $todayStr,
                'is_weekend' => $date->isWeekend(),
                'is_future' => $date->isFuture(),
                'reported_count' => $reportedCount,
                'total_departments' => $totalDepartments,
                'accident_reports' => $accidentReportsByDate[$dateStr] ?? [],
                'record' => $overallStatus ? [
                    'id' => null,
                    'status' => $overallStatus,
                    'overall_status' => $overallStatus,
                    'status_label' => $statusLabel,
                    'incidents_count' => count($dayIncidents),
                    'k3_count' => $k3Count,
                    'env_count' => $envCount,
                    'reported_count' => $reportedCount,
                    'total_departments' => $totalDepartments,
                    'notes' => null,
                    'photo_path' => null,
                    'photo_url' => null,
                    'has_photo' => $hasPhoto,
                    'incidents' => $dayIncidents,
                    'created_by_name' => null,
                    'updated_by_name' => null,
                    'created_at' => null,
                    'updated_at' => null,
                ] : null,
            ];
        }

        $filledDays = $daysInMonth - $emptyDays;
        $totalSlots = $totalDepartments * $daysInMonth;
        $complianceRate = $totalSlots > 0 ? round(($filledSlots / $totalSlots) * 100, 1) : 0;

        $kpi = [
            'total_days' => $daysInMonth,
            'total_departments' => $totalDepartments,
            'ok' => $okDays,
            'ok_pct' => $daysInMonth > 0 ? round(($okDays / $daysInMonth) * 100, 1) : 0,
            'env_issue' => $envIncidentsTotal,
            'env_issue_days' => $envDays,
            'env_issue_pct' => $daysInMonth > 0 ? round(($envDays / $daysInMonth) * 100, 1) : 0,
            'k3_issue' => $k3IncidentsTotal,
            'k3_issue_days' => $k3Days,
            'k3_issue_pct' => $daysInMonth > 0 ? round(($k3Days / $daysInMonth) * 100, 1) : 0,
            'empty' => $emptyDays,
            'empty_pct' => $daysInMonth > 0 ? round(($emptyDays / $daysInMonth) * 100, 1) : 0,
            'filled' => $filledDays,
            'filled_pct' => $daysInMonth > 0 ? round(($filledDays / $daysInMonth) * 100, 1) : 0,
            'filled_slots' => $filledSlots,
            'total_slots' => $totalSlots,
            'compliance_rate' => $complianceRate,
        ];

        return [
            'is_all_mode' => true,
            'department_id' => 'all',
            'year' => $year,
            'month' => $month,
            'month_name' => $this->indonesianMonths()[$month] ?? $firstDay->translatedFormat('F'),
            'days_in_month' => $daysInMonth,
            'start_day_of_week' => $startDayOfWeek,
            'total_departments' => $totalDepartments,
            'days' => $days,
            'kpi' => $kpi,
        ];
    }

    /**
     * Ambil daftar Laporan Kecelakaan Kerja (BM-F-WM-12 R02) per tanggal pada bulan & departemen terkait.
     *
     * @param  array<int, int>  $departmentIds
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function getMonthlyAccidentReportsByDate(array $departmentIds, int $year, int $month): array
    {
        if (empty($departmentIds)) {
            return [];
        }

        $reports = AccidentReport::query()
            ->with('department:id,code,name')
            ->whereIn('department_id', $departmentIds)
            ->whereYear('incident_date', $year)
            ->whereMonth('incident_date', $month)
            ->orderBy('incident_date')
            ->orderBy('incident_time')
            ->get();

        $grouped = [];
        foreach ($reports as $rep) {
            $dateKey = $rep->incident_date->format('Y-m-d');
            $grouped[$dateKey][] = [
                'id' => $rep->id,
                'report_number' => $rep->report_number,
                'accident_classification' => $rep->accident_classification,
                'classification_label' => $rep->classification_label,
                'accident_category' => $rep->accident_category,
                'category_label' => $rep->category_label,
                'victim_name' => $rep->victim_name,
                'department_code' => $rep->department?->code,
                'department_name' => $rep->department?->name,
                'area_location' => $rep->area_location,
                'incident_time' => $rep->formatted_time,
                'chronology' => $rep->chronology_and_root_cause,
                'photo_url' => $rep->photo_url,
                'show_url' => route('accident-reports.show', $rep->id),
                'print_url' => route('accident-reports.print', $rep->id),
            ];
        }

        return $grouped;
    }

    /**
     * Susun payload lengkap untuk Mode Layar TV / Full-Screen Dashboard (Auto-Refresh 60 detik).
     */
    protected function buildTvPayload(int $year, int $month): array
    {
        $departments = Department::forCalendar()->orderBy('code')->get();
        $calendar = $this->buildAllCalendarPayload($departments, $year, $month);

        // Safe Man-Hours & Hari Tanpa LTI/Fatality dari SafetyMetricsService
        $metrics = $this->safetyMetricsService->calculate($year, null, null);
        $safeManHours = $metrics['safe_man_hours'] ?? 0;
        $safeManHoursSince = $metrics['last_lti_date'] ?? null;
        $daysWithoutLti = $this->safetyMetricsService->calculateDaysWithoutLti(null);

        // Progres pengisian departemen HARI INI (x/13)
        $todayStr = now()->format('Y-m-d');
        $todayRecords = SafetyRecord::query()
            ->whereDate('record_date', $todayStr)
            ->whereIn('department_id', $departments->pluck('id'))
            ->get()
            ->keyBy('department_id');

        $todayDeptStatuses = $departments->map(function (Department $dept) use ($todayRecords) {
            /** @var SafetyRecord|null $rec */
            $rec = $todayRecords->get($dept->id);

            return [
                'code' => $dept->code,
                'name' => $dept->name,
                'status' => $rec ? $rec->overall_status : 'empty',
                'incidents_count' => $rec ? (int) $rec->incidents_count : 0,
            ];
        })->values()->all();

        $todayReported = $todayRecords->count();
        $totalDepts = $departments->count();
        $todayPct = $totalDepts > 0 ? round(($todayReported / $totalDepts) * 100, 1) : 0;

        // 5 temuan terbaru bulan ini untuk info cepat di layar TV
        $recentIncidents = SafetyIncident::query()
            ->select('safety_incidents.*')
            ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
            ->with(['safetyRecord.department:id,code,name'])
            ->whereYear('safety_records.record_date', $year)
            ->whereMonth('safety_records.record_date', $month)
            ->orderByDesc('safety_records.record_date')
            ->orderByDesc('safety_incidents.incident_time')
            ->limit(5)
            ->get()
            ->map(function (SafetyIncident $inc) {
                return [
                    'date' => $inc->safetyRecord?->record_date?->translatedFormat('d M'),
                    'time' => $inc->formatted_time,
                    'dept_code' => $inc->safetyRecord?->department?->code ?? '-',
                    'category' => $inc->category,
                    'category_label' => $inc->category_alert_label,
                    'location' => $inc->location ?: '-',
                    'notes' => $inc->notes,
                ];
            })
            ->values()
            ->all();

        return [
            'calendar' => $calendar,
            'days_without_lti' => $daysWithoutLti,
            'safe_man_hours' => [
                'value' => $safeManHours,
                'formatted' => number_format((float) $safeManHours, 0, ',', '.'),
                'since' => $safeManHoursSince,
            ],
            'today' => [
                'date_label' => now()->translatedFormat('l, d F Y'),
                'reported' => $todayReported,
                'total' => $totalDepts,
                'pct' => $todayPct,
                'departments' => $todayDeptStatuses,
            ],
            'recent_incidents' => $recentIncidents,
            'updated_at' => now()->format('H:i:s').' WIB',
        ];
    }

    public static function formatRecord(SafetyRecord $record): array
    {
        $record->loadMissing(['creator:id,name', 'updater:id,name', 'incidents.creator:id,name', 'incidents.updater:id,name']);

        $incidents = $record->incidents->map(fn (SafetyIncident $inc) => self::formatIncident($inc))->values()->all();
        $hasPhoto = ! empty($record->photo_path) || $record->incidents->contains(fn (SafetyIncident $inc) => ! empty($inc->photo_path));

        return [
            'id' => $record->id,
            'status' => $record->overall_status,
            'overall_status' => $record->overall_status,
            'status_label' => $record->status_label,
            'incidents_count' => (int) $record->incidents_count,
            'notes' => $record->notes,
            'photo_path' => $record->photo_path,
            'photo_url' => $record->photo_url,
            'has_photo' => $hasPhoto,
            'incidents' => $incidents,
            'created_by_name' => $record->creator?->name,
            'updated_by_name' => $record->updater?->name,
            'created_at' => $record->created_at?->translatedFormat('d M Y H:i'),
            'updated_at' => $record->updated_at?->translatedFormat('d M Y H:i'),
        ];
    }

    public static function formatIncident(SafetyIncident $incident): array
    {
        return [
            'id' => $incident->id,
            'safety_record_id' => $incident->safety_record_id,
            'incident_time' => $incident->formatted_time,
            'category' => $incident->category,
            'k3_category' => $incident->k3_category,
            'k3_category_label' => $incident->k3_category_label,
            'category_label' => $incident->category_label,
            'category_alert_label' => $incident->category_alert_label,
            'location' => $incident->location,
            'notes' => $incident->notes,
            'photo_path' => $incident->photo_path,
            'photo_url' => $incident->photo_url,
            'created_by_name' => $incident->creator?->name,
            'updated_by_name' => $incident->updater?->name,
            'created_at' => $incident->created_at?->translatedFormat('d M Y H:i'),
            'updated_at' => $incident->updated_at?->translatedFormat('d M Y H:i'),
        ];
    }

    protected function emptyCalendarPayload(int $year, int $month): array
    {
        $firstDay = Carbon::createFromDate($year, $month, 1);

        return [
            'department_id' => null,
            'year' => $year,
            'month' => $month,
            'month_name' => $this->indonesianMonths()[$month] ?? $firstDay->translatedFormat('F'),
            'days_in_month' => $firstDay->daysInMonth,
            'start_day_of_week' => $firstDay->dayOfWeek,
            'days' => [],
            'kpi' => [
                'total_days' => $firstDay->daysInMonth,
                'ok' => 0,
                'ok_pct' => 0,
                'env_issue' => 0,
                'env_issue_days' => 0,
                'env_issue_pct' => 0,
                'k3_issue' => 0,
                'k3_issue_days' => 0,
                'k3_issue_pct' => 0,
                'empty' => $firstDay->daysInMonth,
                'empty_pct' => 100,
                'filled' => 0,
                'filled_pct' => 0,
            ],
        ];
    }

    /**
     * Susun payload Kalender Tahunan (Semua Bulan Jan–Des) untuk 1 departemen atau ALL departemen.
     */
    protected function buildYearlyCalendarPayload(?int $departmentId, Collection $departments, int $year): array
    {
        $monthsData = [];
        $totalDays = 0;
        $okDays = 0;
        $envDays = 0;
        $k3Days = 0;
        $emptyDays = 0;
        $envIncidents = 0;
        $k3Incidents = 0;

        for ($m = 1; $m <= 12; $m++) {
            $mPayload = $departmentId === null
                ? $this->buildAllCalendarPayload($departments, $year, $m)
                : $this->buildCalendarPayload($departmentId, $year, $m);

            $k = $mPayload['kpi'];
            $totalDays += $k['total_days'];
            $okDays += $k['ok'];
            $envDays += $k['env_issue_days'];
            $k3Days += $k['k3_issue_days'];
            $emptyDays += $k['empty'];
            $envIncidents += $k['env_issue'];
            $k3Incidents += $k['k3_issue'];

            $monthsData[] = [
                'month' => $m,
                'month_name' => $mPayload['month_name'],
                'start_day_of_week' => $mPayload['start_day_of_week'],
                'days_in_month' => $mPayload['days_in_month'],
                'kpi' => $k,
                'days' => array_map(fn (array $d) => [
                    'day' => $d['day'],
                    'date' => $d['date'],
                    'is_today' => $d['is_today'],
                    'status' => $d['record']['overall_status'] ?? null,
                    'incidents_count' => (int) ($d['record']['incidents_count'] ?? 0),
                ], $mPayload['days']),
            ];
        }

        $filledDays = $totalDays - $emptyDays;

        $kpi = [
            'total_days' => $totalDays,
            'ok' => $okDays,
            'ok_pct' => $totalDays > 0 ? round(($okDays / $totalDays) * 100, 1) : 0,
            'env_issue' => $envIncidents,
            'env_issue_days' => $envDays,
            'env_issue_pct' => $totalDays > 0 ? round(($envDays / $totalDays) * 100, 1) : 0,
            'k3_issue' => $k3Incidents,
            'k3_issue_days' => $k3Days,
            'k3_issue_pct' => $totalDays > 0 ? round(($k3Days / $totalDays) * 100, 1) : 0,
            'empty' => $emptyDays,
            'empty_pct' => $totalDays > 0 ? round(($emptyDays / $totalDays) * 100, 1) : 0,
            'filled' => $filledDays,
            'filled_pct' => $totalDays > 0 ? round(($filledDays / $totalDays) * 100, 1) : 0,
        ];

        return [
            'calendar' => [
                'is_all_mode' => $departmentId === null,
                'is_all_month' => true,
                'department_id' => $departmentId ?? 'all',
                'year' => $year,
                'month' => 'all',
                'month_name' => 'Semua Bulan',
                'days_in_month' => $totalDays,
                'start_day_of_week' => 0,
                'days' => [],
                'kpi' => $kpi,
            ],
            'months' => $monthsData,
        ];
    }

    protected function buildAllDepartmentsSummary($departments, int $year, ?int $month): array
    {
        $okCounts = SafetyRecord::query()
            ->selectRaw('department_id, COUNT(*) as total')
            ->where('overall_status', SafetyRecord::STATUS_OK)
            ->whereYear('record_date', $year)
            ->when($month !== null, fn ($q) => $q->whereMonth('record_date', $month))
            ->groupBy('department_id')
            ->pluck('total', 'department_id');

        $incidentRows = SafetyIncident::query()
            ->selectRaw('safety_records.department_id, safety_incidents.category, COUNT(*) as total')
            ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
            ->whereYear('safety_records.record_date', $year)
            ->when($month !== null, fn ($q) => $q->whereMonth('safety_records.record_date', $month))
            ->groupBy('safety_records.department_id', 'safety_incidents.category')
            ->get();

        $incidentGrouped = [];
        foreach ($incidentRows as $row) {
            $incidentGrouped[$row->department_id][$row->category] = (int) $row->total;
        }

        $summary = [];
        foreach ($departments as $dept) {
            $counts = $incidentGrouped[$dept->id] ?? [];
            $summary[] = [
                'id' => $dept->id,
                'code' => $dept->code,
                'name' => $dept->name,
                'ok' => (int) ($okCounts[$dept->id] ?? 0),
                'env_issue' => $counts[SafetyRecord::STATUS_ENV_ISSUE] ?? 0,
                'k3_issue' => $counts[SafetyRecord::STATUS_K3_ISSUE] ?? 0,
            ];
        }

        return $summary;
    }

    public static function indonesianMonths(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }
}
