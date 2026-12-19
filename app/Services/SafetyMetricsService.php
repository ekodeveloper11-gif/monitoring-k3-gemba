<?php

namespace App\Services;

use App\Models\AccidentReport;
use App\Models\MonthlyManHour;
use App\Models\NotificationSetting;
use App\Models\SafetyRecord;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SafetyMetricsService
{
    public const MAN_HOURS_MULTIPLIER = 1_000_000;

    public const WORK_HOURS_PER_DAY = 8.0;

    /**
     * Hitung seluruh Indikator Kinerja K3 (Lagging & Leading Indicators)
     * beserta tren LTIFR & TRIFR sepanjang 12 bulan pada tahun terpilih.
     */
    public function calculate(int $year, ?int $month = null, ?int $departmentId = null): array
    {
        $monthlyHoursMap = $this->resolveMonthlyManHoursForYear($year, $departmentId);

        // 1. Total Man-Hours & Rata-rata Karyawan pada periode terpilih
        $totalManHours = 0.0;
        $employeeValues = [];

        if ($month !== null) {
            $mData = $monthlyHoursMap[$month] ?? ['man_hours' => 0.0, 'employees' => 0];
            $totalManHours = $mData['man_hours'];
            if ($mData['employees'] > 0) {
                $employeeValues[] = $mData['employees'];
            }
        } else {
            for ($m = 1; $m <= 12; $m++) {
                $mData = $monthlyHoursMap[$m] ?? ['man_hours' => 0.0, 'employees' => 0];
                $totalManHours += $mData['man_hours'];
                if ($mData['employees'] > 0) {
                    $employeeValues[] = $mData['employees'];
                }
            }
        }

        $avgEmployees = ! empty($employeeValues)
            ? (int) round(array_sum($employeeValues) / count($employeeValues))
            : 0;

        // 2. Ambil seluruh AccidentReport khusus Work Accident (workplace_incident) pada tahun terpilih
        // Kasus commuting_accident tidak dihitung dalam Indikator Kinerja K3 (LTIFR, SR, TRIFR, IR, Nearmiss Ratio)
        $yearReports = AccidentReport::query()
            ->where('accident_classification', 'workplace_incident')
            ->whereYear('incident_date', $year)
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->get(['id', 'incident_date', 'accident_category', 'lost_time_value', 'lost_time_unit']);

        $periodReports = $month !== null
            ? $yearReports->filter(fn (AccidentReport $r) => (int) $r->incident_date->month === $month)
            : $yearReports;

        $counts = $this->countCategories($periodReports);
        $lostDaysLti = $this->sumLtiLostDays($periodReports);

        // 3. Hitung 6 Indikator Utama (aman terhadap division by zero)
        $hasManHours = $totalManHours > 0;
        $lti = $counts['lti'];
        $fatality = $counts['fatality'];
        $mtc = $counts['mtc'];
        $fac = $counts['fac'];
        $nearmiss = $counts['nearmiss'];
        $recordable = $fatality + $lti + $mtc;

        $ltifr = $hasManHours ? round(($lti * self::MAN_HOURS_MULTIPLIER) / $totalManHours, 2) : null;
        $sr = $hasManHours ? round(($lostDaysLti * self::MAN_HOURS_MULTIPLIER) / $totalManHours, 2) : null;
        $trifr = $hasManHours ? round(($recordable * self::MAN_HOURS_MULTIPLIER) / $totalManHours, 2) : null;
        $ir = $avgEmployees > 0 ? round((($lti + $mtc) / $avgEmployees) * 100, 2) : null;

        // Safe Man-Hours sejak LTI / Fatality terakhir
        $safeData = $this->calculateSafeManHours($year, $month, $departmentId);

        // Nearmiss Ratio = Nearmiss / (LTI + MTC + FAC)
        $injuryDenominator = $lti + $mtc + $fac;
        $nearmissRatio = $injuryDenominator > 0 ? round($nearmiss / $injuryDenominator, 2) : null;
        $nearmissRatioDisplay = $injuryDenominator > 0
            ? number_format($nearmissRatio, 2, ',', '.').' : 1'
            : $nearmiss.' kasus';

        // 4. Tren LTIFR & TRIFR 12 Bulan (Jan–Des) pada tahun terpilih
        $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $trendLtifr = [];
        $trendTrifr = [];
        $trendManHours = [];

        for ($m = 1; $m <= 12; $m++) {
            $mHours = $monthlyHoursMap[$m]['man_hours'] ?? 0.0;
            $mReports = $yearReports->filter(fn (AccidentReport $r) => (int) $r->incident_date->month === $m);
            $mCounts = $this->countCategories($mReports);
            $mRecordable = $mCounts['fatality'] + $mCounts['lti'] + $mCounts['mtc'];

            $trendManHours[] = round($mHours, 2);
            $trendLtifr[] = $mHours > 0 ? round(($mCounts['lti'] * self::MAN_HOURS_MULTIPLIER) / $mHours, 2) : 0.0;
            $trendTrifr[] = $mHours > 0 ? round(($mRecordable * self::MAN_HOURS_MULTIPLIER) / $mHours, 2) : 0.0;
        }

        return [
            'has_man_hours' => $hasManHours,
            'total_man_hours' => round($totalManHours, 2),
            'avg_employees' => $avgEmployees,
            'counts' => $counts,
            'lost_days_lti' => round($lostDaysLti, 2),
            'ltifr' => $ltifr,
            'ltifr_display' => $ltifr !== null ? number_format($ltifr, 2, ',', '.') : '-',
            'fr' => $ltifr,
            'sr' => $sr,
            'sr_display' => $sr !== null ? number_format($sr, 2, ',', '.') : '-',
            'trifr' => $trifr,
            'trifr_display' => $trifr !== null ? number_format($trifr, 2, ',', '.') : '-',
            'ir' => $ir,
            'ir_display' => $ir !== null ? number_format($ir, 2, ',', '.').'%' : '-',
            'safe_man_hours' => $safeData['safe_man_hours'],
            'safe_man_hours_display' => number_format($safeData['safe_man_hours'], 0, ',', '.'),
            'last_lti_date' => $safeData['last_lti_date'],
            'nearmiss_ratio' => $nearmissRatio,
            'nearmiss_ratio_display' => $nearmissRatioDisplay,
            'nearmiss_denominator' => $injuryDenominator,
            'trend' => [
                'labels' => $shortMonths,
                'ltifr' => $trendLtifr,
                'trifr' => $trendTrifr,
                'man_hours' => $trendManHours,
            ],
        ];
    }

    /**
     * Ambil map man-hours bulanan (1..12) untuk 1 tahun.
     * Jika $departmentId null: prioritaskan baris total perusahaan (department_id IS NULL) untuk bulan tsb,
     * atau jumlahkan baris per departemen jika baris total perusahaan belum diisi.
     *
     * @return array<int, array{man_hours: float, employees: int}>
     */
    protected function resolveMonthlyManHoursForYear(int $year, ?int $departmentId): array
    {
        $rows = MonthlyManHour::query()
            ->where('year', $year)
            ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
            ->get();

        $map = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthRows = $rows->where('month', $m);

            if ($departmentId !== null) {
                $map[$m] = [
                    'man_hours' => (float) $monthRows->sum('total_man_hours'),
                    'employees' => (int) $monthRows->sum('total_employees'),
                ];
            } else {
                $companyRow = $monthRows->firstWhere('department_id', null);
                if ($companyRow) {
                    $map[$m] = [
                        'man_hours' => (float) $companyRow->total_man_hours,
                        'employees' => (int) $companyRow->total_employees,
                    ];
                } else {
                    $map[$m] = [
                        'man_hours' => (float) $monthRows->sum('total_man_hours'),
                        'employees' => (int) $monthRows->sum('total_employees'),
                    ];
                }
            }
        }

        return $map;
    }

    /**
     * Hitung Safe Man-Hours = akumulasi total_man_hours sejak tanggal kejadian LTI atau Fatality terakhir.
     *
     * @return array{safe_man_hours: float, last_lti_date: string|null}
     */
    protected function calculateSafeManHours(int $year, ?int $month, ?int $departmentId): array
    {
        $periodEnd = $month !== null
            ? Carbon::createFromDate($year, $month, 1)->endOfMonth()
            : Carbon::createFromDate($year, 12, 31)->endOfDay();

        $lastSevere = AccidentReport::query()
            ->where('accident_classification', 'workplace_incident')
            ->whereIn('accident_category', ['lti', 'fatality'])
            ->whereDate('incident_date', '<=', $periodEnd->format('Y-m-d'))
            ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->first(['incident_date']);

        $allManHourRows = MonthlyManHour::query()
            ->where(function ($q) use ($year, $month) {
                if ($month !== null) {
                    $q->where('year', '<', $year)
                        ->orWhere(function ($q2) use ($year, $month) {
                            $q2->where('year', $year)->where('month', '<=', $month);
                        });
                } else {
                    $q->where('year', '<=', $year);
                }
            })
            ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
            ->get();

        // Kelompokkan per (year, month) tanpa double-counting
        $byYearMonth = [];
        foreach ($allManHourRows->groupBy(fn ($r) => $r->year.'-'.$r->month) as $key => $group) {
            $first = $group->first();
            $y = (int) $first->year;
            $m = (int) $first->month;

            if ($departmentId !== null) {
                $hours = (float) $group->sum('total_man_hours');
            } else {
                $companyRow = $group->firstWhere('department_id', null);
                $hours = $companyRow ? (float) $companyRow->total_man_hours : (float) $group->sum('total_man_hours');
            }

            $byYearMonth[] = ['year' => $y, 'month' => $m, 'hours' => $hours];
        }

        if (! $lastSevere) {
            $totalSafe = array_sum(array_column($byYearMonth, 'hours'));

            return [
                'safe_man_hours' => round($totalSafe, 2),
                'last_lti_date' => null,
            ];
        }

        $lastDate = $lastSevere->incident_date->copy();
        $lastY = (int) $lastDate->year;
        $lastM = (int) $lastDate->month;
        $daysInLastMonth = $lastDate->daysInMonth;
        $remainingDaysRatio = max(0, ($daysInLastMonth - $lastDate->day) / $daysInLastMonth);

        $safeHours = 0.0;
        foreach ($byYearMonth as $entry) {
            if ($entry['year'] > $lastY || ($entry['year'] === $lastY && $entry['month'] > $lastM)) {
                $safeHours += $entry['hours'];
            } elseif ($entry['year'] === $lastY && $entry['month'] === $lastM) {
                $safeHours += $entry['hours'] * $remainingDaysRatio;
            }
        }

        return [
            'safe_man_hours' => round($safeHours, 2),
            'last_lti_date' => $lastDate->translatedFormat('d M Y'),
        ];
    }

    /**
     * @return array{fatality: int, lti: int, mtc: int, fac: int, nearmiss: int, property_damage: int}
     */
    protected function countCategories(Collection $reports): array
    {
        $counts = [
            'fatality' => 0,
            'lti' => 0,
            'mtc' => 0,
            'fac' => 0,
            'nearmiss' => 0,
            'property_damage' => 0,
        ];

        foreach ($reports as $report) {
            if (isset($counts[$report->accident_category])) {
                $counts[$report->accident_category]++;
            }
        }

        return $counts;
    }

    protected function sumLtiLostDays(Collection $reports): float
    {
        $days = 0.0;

        foreach ($reports as $report) {
            if ($report->accident_category !== 'lti' || $report->lost_time_value === null) {
                continue;
            }

            $val = (float) $report->lost_time_value;
            if ($report->lost_time_unit === 'jam') {
                $days += $val / self::WORK_HOURS_PER_DAY;
            } else {
                $days += $val;
            }
        }

        return $days;
    }

    /**
     * Hitung Jumlah Hari Tanpa LTI / Fatality + Rekor Tertinggi (Longest Streak).
     *
     * @return array{
     *   days: int|null,
     *   display: string,
     *   has_lti: bool,
     *   last_lti_date: string|null,
     *   last_lti_iso: string|null,
     *   baseline_date: string|null,
     *   subtext: string,
     *   tone: string,
     *   best_record: int|null,
     *   best_record_display: string|null
     * }
     */
    public function calculateDaysWithoutLti(?int $departmentId = null): array
    {
        $today = Carbon::today();

        // Ambil seluruh kejadian LTI / Fatality khusus Work Accident (workplace_incident)
        // Kasus commuting_accident tidak dihitung dan tidak mereset hitungan hari.
        $ltiReports = AccidentReport::query()
            ->where('accident_classification', 'workplace_incident')
            ->whereIn('accident_category', ['lti', 'fatality'])
            ->whereDate('incident_date', '<=', $today->format('Y-m-d'))
            ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
            ->orderBy('incident_date')
            ->orderBy('id')
            ->get(['id', 'department_id', 'incident_date']);

        $ltiDates = $ltiReports
            ->map(fn (AccidentReport $r) => $r->incident_date->copy()->startOfDay())
            ->unique(fn (Carbon $d) => $d->format('Y-m-d'))
            ->values();

        $baselineDate = NotificationSetting::current()->lti_baseline_date?->copy()->startOfDay();

        $firstCalendarDateRaw = SafetyRecord::query()
            ->when($departmentId !== null, fn ($q) => $q->where('department_id', $departmentId))
            ->whereDate('record_date', '<=', $today->format('Y-m-d'))
            ->min('record_date');
        $firstCalendarDate = $firstCalendarDateRaw ? Carbon::parse($firstCalendarDateRaw)->startOfDay() : null;

        // Tentukan titik awal referensi jika ingin menghitung streak sebelum LTI pertama
        $originDate = $baselineDate ?: $firstCalendarDate;

        $hasLti = $ltiDates->isNotEmpty();
        $lastLti = $hasLti ? $ltiDates->last() : null;
        /** @var AccidentReport|null $lastLtiReport */
        $lastLtiReport = $hasLti ? $ltiReports->last() : null;

        $effectiveLastDate = null;
        $lastLtiSource = null;
        $lastLtiDepartmentId = null;
        $lastLtiReportId = null;

        if ($hasLti && $lastLti) {
            $days = (int) $lastLti->diffInDays($today);
            $effectiveLastDate = $lastLti;
            $lastLtiSource = 'report';
            $lastLtiDepartmentId = $lastLtiReport?->department_id ?: ($departmentId ?? 'all');
            $lastLtiReportId = $lastLtiReport?->id;
        } elseif ($baselineDate) {
            $days = (int) max(0, $baselineDate->diffInDays($today, false));
            $effectiveLastDate = $baselineDate;
            $lastLtiSource = 'baseline';
            $lastLtiDepartmentId = $departmentId ?? 'all';
        } elseif ($firstCalendarDate) {
            $days = (int) max(0, $firstCalendarDate->diffInDays($today, false));
            $effectiveLastDate = $firstCalendarDate;
            $lastLtiSource = 'baseline';
            $lastLtiDepartmentId = $departmentId ?? 'all';
        } else {
            $days = null;
        }

        // Hitung Rekor Tertinggi (Longest Streak)
        $streaks = [];
        if ($days !== null) {
            $streaks[] = $days;
        }
        if ($hasLti) {
            if ($originDate && $originDate->lt($ltiDates->first())) {
                $streaks[] = (int) $originDate->diffInDays($ltiDates->first());
            }
            for ($i = 1; $i < $ltiDates->count(); $i++) {
                $gap = (int) $ltiDates[$i - 1]->diffInDays($ltiDates[$i]);
                $streaks[] = max(0, $gap - 1);
            }
        }
        $bestRecord = ! empty($streaks) ? max($streaks) : null;

        // Pewarnaan dinamis: Merah jika 0 hari, Kuning/Amber jika 1-29 hari, Hijau/Emerald jika >= 30 hari atau nihil
        if ($days === 0) {
            $tone = 'red';
        } elseif ($days !== null && $days < 30) {
            $tone = 'amber';
        } else {
            $tone = 'emerald';
        }

        $formattedEffectiveDate = $effectiveLastDate ? $this->formatIndonesianDate($effectiveLastDate) : null;

        if ($formattedEffectiveDate) {
            $subtext = 'LTI terakhir (Work Accident): '.$formattedEffectiveDate;
        } else {
            $subtext = 'Belum ada tercatat Work Accident LTI/Fatality';
        }

        $lastLtiYear = $effectiveLastDate ? (int) $effectiveLastDate->year : null;
        $lastLtiMonth = $effectiveLastDate ? (int) $effectiveLastDate->month : null;
        $lastLtiDay = $effectiveLastDate ? (int) $effectiveLastDate->day : null;
        $lastLtiIso = $effectiveLastDate?->format('Y-m-d');

        $lastLtiCalendarUrl = $effectiveLastDate ? route('calendar.index', [
            'department' => $lastLtiDepartmentId ?? 'all',
            'year' => $lastLtiYear,
            'month' => $lastLtiMonth,
            'highlight_date' => $lastLtiIso,
        ]) : null;

        $lastLtiReportUrl = $lastLtiReportId
            ? route('accident-reports.show', $lastLtiReportId)
            : null;

        return [
            'days' => $days,
            'display' => $days !== null ? number_format($days, 0, ',', '.').' Hari' : '-',
            'has_lti' => $hasLti,
            'last_lti_date' => $formattedEffectiveDate,
            'last_lti_date_formatted' => $formattedEffectiveDate,
            'last_lti_iso' => $lastLtiIso,
            'last_lti_year' => $lastLtiYear,
            'last_lti_month' => $lastLtiMonth,
            'last_lti_day' => $lastLtiDay,
            'last_lti_department_id' => $lastLtiDepartmentId,
            'last_lti_report_id' => $lastLtiReportId,
            'last_lti_calendar_url' => $lastLtiCalendarUrl,
            'last_lti_report_url' => $lastLtiReportUrl,
            'last_lti_source' => $lastLtiSource,
            'baseline_date' => $baselineDate ? $this->formatIndonesianDate($baselineDate) : null,
            'subtext' => $subtext,
            'tone' => $tone,
            'best_record' => $bestRecord,
            'best_record_display' => $bestRecord !== null ? number_format($bestRecord, 0, ',', '.').' Hari' : null,
        ];
    }

    protected function formatIndonesianDate(Carbon $date): string
    {
        $months = [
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

        return $date->day.' '.($months[$date->month] ?? $date->format('F')).' '.$date->year;
    }
}
