@extends('layouts.app')

@section('title', 'Kalender K3 & Lingkungan')

@section('content')
@php
    $authUser = auth()->user();
    $effectiveMonth = $month ?? now()->month;
    $prevDate = \Carbon\Carbon::createFromDate($year, $effectiveMonth, 1)->subMonth();
    $nextDate = \Carbon\Carbon::createFromDate($year, $effectiveMonth, 1)->addMonth();
    $navDeptParam = $isAllMode ? 'all' : $selectedDepartment?->id;
    $printDeptParam = $isAllMode ? 'all' : ($selectedDepartment?->id ?? 'all');
    $periodHeading = $isAllMonth ? "Tahun {$year} (Semua Bulan)" : (($months[$month] ?? $month).' '.$year);
@endphp

<div x-data="k3CalendarApp({
        initialCalendar: @js($calendarData),
        isAllMode: @js($isAllMode),
        departmentId: {{ $isAllMode ? "'all'" : ($selectedDepartment?->id ?? 'null') }},
        departmentCode: @js($isAllMode ? 'ALL' : ($selectedDepartment?->code ?? '')),
        departmentName: @js($isAllMode ? 'Semua Departemen ('.$departments->count().' Dept)' : ($selectedDepartment?->name ?? '')),
        canEdit: @js($canEdit),
        highlightDate: @js($highlightDate),
        storeUrl: '{{ route('safety-records.store') }}',
        quickCycleUrl: '{{ route('safety-records.quick-cycle') }}',
        deleteUrlBase: '{{ url('/safety-records') }}',
        incidentStoreUrl: '{{ route('safety-incidents.store') }}',
        incidentBaseUrl: '{{ url('/safety-incidents') }}',
        accidentCreateUrl: '{{ route('accident-reports.create') }}'
    })"
    x-init="init()"
    class="space-y-6">

    <!-- Page Title & Quick Export -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    ISO 45001 &amp; 14001
                </span>
                @if($isAllMode)
                    <span class="inline-flex items-center rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-bold text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-200">
                        ALL — Semua Departemen ({{ $departments->count() }} Dept)
                    </span>
                @elseif($selectedDepartment)
                    <span class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                        {{ $selectedDepartment->code }} — {{ $selectedDepartment->name }}
                    </span>
                @endif
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Safety &amp; Environmental Cross Calendar
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Monitoring harian K3 &amp; Lingkungan (Multi-Kejadian) — Periode <strong class="dark:text-slate-200">{{ $periodHeading }}</strong>
            </p>
        </div>

        <!-- Export, Print A4 & Mode TV Controls -->
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('calendar.tv') }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-slate-800 dark:bg-beva-600 dark:hover:bg-beva-500"
               title="Buka tampilan Layar TV / Full-Screen Dashboard (Auto-Refresh 60 detik)">
                <svg class="h-4 w-4 text-emerald-400 dark:text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
                Mode TV
            </a>
            <a href="{{ route('calendar.print', ['department' => $printDeptParam, 'month' => $effectiveMonth, 'year' => $year]) }}"
               target="_blank"
               class="inline-flex items-center gap-1.5 rounded-xl border border-beva-300 bg-beva-50 px-3 py-2 text-xs sm:text-sm font-bold text-beva-800 shadow-sm transition hover:bg-beva-100 dark:border-beva-700 dark:bg-beva-950/60 dark:text-beva-200 dark:hover:bg-beva-900/60"
               title="Cetak / Simpan PDF 1 Halaman A4 Landscape">
                <svg class="h-4 w-4 text-beva-600 dark:text-beva-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak / PDF
            </a>
            @if($selectedDepartment && !$isAllMonth)
                <a href="{{ route('export.calendar', ['department_id' => $selectedDepartment->id, 'month' => $effectiveMonth, 'year' => $year, 'format' => 'excel']) }}"
                   class="btn-secondary text-xs sm:text-sm">
                    <svg class="h-4 w-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>
                    </svg>
                    Ekspor Excel
                </a>
                <a href="{{ route('export.calendar', ['department_id' => $selectedDepartment->id, 'month' => $effectiveMonth, 'year' => $year, 'format' => 'csv']) }}"
                   class="btn-secondary text-xs sm:text-sm">
                    <svg class="h-4 w-4 text-slate-600 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    Ekspor CSV
                </a>
            @endif
        </div>
    </div>

    <!-- Role / Permission / ALL Mode Banner -->
    @if($isAllMode)
        <div class="flex flex-col gap-3 rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-800/60 dark:bg-indigo-950/40 dark:text-indigo-200">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 flex-shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    <strong>Kalender Gabungan (ALL — {{ $departments->count() }} Departemen):</strong> Menampilkan status prioritas tertinggi (Merah &gt; Oranye &gt; Hijau) &amp; progres pelaporan harian (<code>x/{{ $departments->count() }}</code>). Klik tanggal untuk melihat detail kejadian lintas departemen, atau gunakan <strong>Cetak / PDF</strong> &amp; <strong>Mode TV</strong>.
                </span>
            </div>
            @if($authUser->isPic() && $authUser->department)
                <a href="{{ route('calendar.index', ['department_id' => $authUser->department_id, 'month' => $month, 'year' => $year]) }}"
                   class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-indigo-700 whitespace-nowrap">
                    Input Dept. Saya ({{ $authUser->department->code }})
                </a>
            @endif
        </div>
    @elseif($authUser->isPic() && !$canEdit && $authUser->department)
        <div class="flex flex-col gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center sm:justify-between dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-200">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 flex-shrink-0 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    Anda sedang melihat departemen lain dalam mode <strong>Lihat Saja (Read-Only)</strong>. Anda memiliki hak edit untuk departemen <strong>{{ $authUser->department->display_name }}</strong>.
                </span>
            </div>
            <a href="{{ route('calendar.index', ['department_id' => $authUser->department_id, 'month' => $month, 'year' => $year]) }}"
               class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-700 whitespace-nowrap">
                Ke Departemen Saya ({{ $authUser->department->code }})
            </a>
        </div>
    @elseif($authUser->isViewer())
        <div class="flex items-center gap-2.5 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-2.5 text-xs sm:text-sm text-sky-900 dark:border-sky-800/60 dark:bg-sky-950/40 dark:text-sky-200">
            <svg class="h-5 w-5 flex-shrink-0 text-sky-600 dark:text-sky-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <span><strong>Mode Viewer / Manajemen:</strong> Klik bulatan tanggal untuk melihat daftar kejadian, audit trail, dan foto bukti temuan.</span>
        </div>
    @endif

    <!-- Filter & Quick Mode Control Bar -->
    <div class="card-k3 p-4 sm:p-5">
        <form method="GET" action="{{ route('calendar.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-4">
                <label for="department_id" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Departemen</label>
                <select id="department_id" name="department_id" onchange="this.form.submit()" class="form-input-k3 mt-1 font-medium">
                    <option value="all" @selected($isAllMode)>
                        ALL — Semua Departemen (Gabungan {{ $departments->count() }} Dept)
                    </option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(!$isAllMode && $selectedDepartment && $selectedDepartment->id === $dept->id)>
                            {{ $dept->code }} — {{ $dept->name }}
                            @if($authUser->isPic() && $authUser->department_id === $dept->id)
                                (Dept. Anda - Bisa Edit)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="month" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bulan</label>
                <select id="month" name="month" onchange="this.form.submit()" class="form-input-k3 mt-1 font-medium">
                    <option value="all" @selected($isAllMonth)>Semua Bulan (Tahunan {{ $year }})</option>
                    @foreach($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected(!$isAllMonth && $month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="year" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahun</label>
                <select id="year" name="year" onchange="this.form.submit()" class="form-input-k3 mt-1 font-medium">
                    @foreach($years as $yOpt)
                        <option value="{{ $yOpt }}" @selected($year === $yOpt)>{{ $yOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 lg:col-span-3 lg:justify-end">
                @if($isAllMonth)
                    <div class="inline-flex rounded-lg border border-slate-300 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => 'all', 'year' => $year - 1]) }}"
                           class="rounded-l-lg px-2.5 py-2 text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700" title="Tahun Sebelumnya">
                            &lsaquo;
                        </a>
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => now()->month, 'year' => now()->year]) }}"
                           class="border-x border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700">
                            Bulan Ini
                        </a>
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => 'all', 'year' => $year + 1]) }}"
                           class="rounded-r-lg px-2.5 py-2 text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700" title="Tahun Berikutnya">
                            &rsaquo;
                        </a>
                    </div>
                @else
                    <div class="inline-flex rounded-lg border border-slate-300 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => $prevDate->month, 'year' => $prevDate->year]) }}"
                           class="rounded-l-lg px-2.5 py-2 text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700" title="Bulan Sebelumnya">
                            &lsaquo;
                        </a>
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => now()->month, 'year' => now()->year]) }}"
                           class="border-x border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-700">
                            Bulan Ini
                        </a>
                        <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => $nextDate->month, 'year' => $nextDate->year]) }}"
                           class="rounded-r-lg px-2.5 py-2 text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-700" title="Bulan Berikutnya">
                            &rsaquo;
                        </a>
                    </div>
                @endif
            </div>
        </form>

        @if($canEdit)
            <div class="mt-4 flex flex-col gap-2 border-t border-slate-100 pt-3.5 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                <label class="inline-flex cursor-pointer items-center gap-3">
                    <button type="button"
                            role="switch"
                            :aria-checked="quickMode"
                            @click="quickMode = !quickMode"
                            class="relative inline-flex h-6 w-11 flex-shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 dark:focus:ring-offset-slate-900"
                            :class="quickMode ? 'bg-emerald-600' : 'bg-slate-300 dark:bg-slate-700'">
                        <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow transition duration-200"
                              :class="quickMode ? 'translate-x-5' : 'translate-x-0'"></span>
                    </button>
                    <div>
                        <span class="text-sm font-bold text-slate-800 dark:text-slate-100">Mode Klik Cepat (Cycle)</span>
                        <span x-show="quickMode" x-cloak class="ml-1.5 inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">Aktif</span>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Klik langsung tanggal untuk mengisi cepat <strong class="dark:text-slate-200">Hijau (OK)</strong> atau <strong class="dark:text-slate-200">Reset</strong>. Untuk mencatat satu atau beberapa kejadian Oranye/Merah, nonaktifkan mode ini atau klik tanggal temuan.
                        </p>
                    </div>
                </label>
            </div>
        @endif
    </div>

    <!-- Banner Menonjol: Hari Tanpa LTI / Fatality -->
    @php
        $ltiTone = $daysWithoutLti['tone'] ?? 'emerald';
        $ltiBannerClass = match ($ltiTone) {
            'red' => 'border-red-300 bg-gradient-to-r from-red-600 via-red-600 to-rose-700 text-white dark:border-red-800',
            'amber' => 'border-amber-300 bg-gradient-to-r from-amber-500 via-amber-500 to-orange-500 text-slate-950 dark:border-amber-700',
            default => 'border-emerald-300 bg-gradient-to-r from-emerald-600 via-emerald-600 to-teal-700 text-white dark:border-emerald-800',
        };
        $ltiSubClass = $ltiTone === 'amber' ? 'text-slate-900/85' : 'text-white/90';
        $ltiChipClass = $ltiTone === 'amber'
            ? 'bg-slate-950/15 text-slate-950'
            : 'bg-white/15 text-white';
    @endphp
    <div class="relative overflow-hidden rounded-2xl border p-4 sm:p-5 shadow-md {{ $ltiBannerClass }}">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="flex h-12 w-12 sm:h-14 sm:w-14 flex-shrink-0 items-center justify-center rounded-2xl {{ $ltiChipClass }}">
                    @if($ltiTone === 'red')
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    @else
                        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    @endif
                </div>
                <div>
                    <div class="text-xs font-extrabold uppercase tracking-widest {{ $ltiSubClass }}">
                        Hari Tanpa LTI / Fatality (Work Accident)
                        <span class="opacity-80">• {{ $isAllMode ? 'Seluruh Perusahaan (ALL)' : $selectedDepartment?->code }}</span>
                    </div>
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <span class="text-3xl sm:text-4xl font-black tracking-tight leading-none">{{ $daysWithoutLti['display'] }}</span>
                        <span class="text-xs sm:text-sm font-semibold {{ $ltiSubClass }}">
                            {{ $daysWithoutLti['subtext'] }}
                            <span class="opacity-80">(Commuting Accident tidak dihitung)</span>
                        </span>
                        @if(!empty($daysWithoutLti['last_lti_calendar_url']))
                            <a href="{{ $daysWithoutLti['last_lti_calendar_url'] }}"
                               class="inline-flex items-center gap-1 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $ltiTone === 'amber' ? 'bg-slate-950/15 hover:bg-slate-950/25 text-slate-950' : 'bg-white/20 hover:bg-white/30 text-white' }}"
                               title="Lompat ke tanggal kejadian LTI terakhir di Kalender K3">
                                <span>Telusuri Kejadian</span>
                                <span aria-hidden="true">&#8599;</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                @if($daysWithoutLti['best_record_display'])
                    <div class="rounded-xl px-3.5 py-2 text-right {{ $ltiChipClass }}">
                        <div class="text-[10px] font-bold uppercase tracking-wider opacity-85">Rekor Tertinggi</div>
                        <div class="text-sm sm:text-base font-black leading-tight">{{ $daysWithoutLti['best_record_display'] }}</div>
                    </div>
                @endif
                @if($authUser->isAdmin())
                    <a href="{{ route('settings.notifications') }}#lti_baseline_date"
                       class="rounded-xl px-3 py-2 text-[11px] font-bold transition hover:opacity-100 opacity-85 {{ $ltiChipClass }}"
                       title="Atur Tanggal Mulai (Baseline Date) di Pengaturan Admin">
                        Atur Baseline
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- 4 Real-Time KPI Cards -->
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Hari OK (Hijau)</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-100 text-emerald-600 dark:bg-emerald-900/50 dark:text-emerald-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-emerald-600 dark:text-emerald-400" x-text="kpi.ok"></span>
                <span class="text-xs font-semibold text-slate-400" x-text="`/ ${kpi.total_days} hari`"></span>
            </div>
            <div class="mt-1 text-xs font-bold text-emerald-700 dark:text-emerald-400" x-text="`${kpi.ok_pct}% dari bulan ini`"></div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-orange-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Isu Lingkungan</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-orange-100 text-orange-600 dark:bg-orange-900/50 dark:text-orange-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-orange-600 dark:text-orange-400" x-text="kpi.env_issue"></span>
                <span class="text-xs font-semibold text-slate-400">kejadian</span>
            </div>
            <div class="mt-1 text-xs font-bold text-orange-700 dark:text-orange-400" x-text="`${kpi.env_issue_days ?? 0} hari berstatus oranye`"></div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-red-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Isu K3 (Merah)</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/50 dark:text-red-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-red-600 dark:text-red-400" x-text="kpi.k3_issue"></span>
                <span class="text-xs font-semibold text-slate-400">kejadian</span>
            </div>
            <div class="mt-1 text-xs font-bold text-red-700 dark:text-red-400" x-text="`${kpi.k3_issue_days ?? 0} hari berstatus merah`"></div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-slate-400 dark:bg-slate-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Belum Diisi</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl sm:text-3xl font-extrabold text-slate-600 dark:text-slate-300" x-text="kpi.empty"></span>
                <span class="text-xs font-semibold text-slate-400">hari</span>
            </div>
            <div class="mt-1 text-xs font-bold text-slate-500 dark:text-slate-400" x-text="`${kpi.empty_pct}% belum terisi`"></div>
        </div>
    </div>

    <!-- Stacked Progress Bar & Legend -->
    <div class="card-k3 p-4">
        <div class="mb-2 flex items-center justify-between text-xs font-semibold text-slate-600 dark:text-slate-300">
            <span>Progres Pengisian Bulanan (<span x-text="kpi.filled"></span>/<span x-text="kpi.total_days"></span> hari)</span>
            <span x-text="`${kpi.filled_pct}% terisi`"></span>
        </div>
        <div class="flex h-3 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
            <div class="bg-emerald-500 transition-all duration-300" :style="`width: ${kpi.ok_pct}%`" title="OK / Aman"></div>
            <div class="bg-orange-500 transition-all duration-300" :style="`width: ${kpi.env_issue_pct}%`" title="Isu Lingkungan"></div>
            <div class="bg-red-600 transition-all duration-300" :style="`width: ${kpi.k3_issue_pct}%`" title="Isu K3"></div>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-emerald-500"></span> OK / Aman</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-orange-500"></span> Isu Lingkungan (Wajib Foto)</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-red-600"></span> Isu K3 (Wajib Foto)</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-slate-300 dark:bg-slate-600"></span> Belum Diisi</span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] font-extrabold text-slate-950">2</span>
                Multi-Kejadian (&gt;1)
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex h-4 w-4 items-center justify-center rounded-full bg-slate-900 text-white dark:bg-slate-700">
                    <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </span>
                Memiliki Foto Bukti
            </span>
        </div>
    </div>

    <!-- Interactive Calendar Grid (Bulanan) atau Grid 12 Mini-Kalender (Semua Bulan / Tahunan) -->
    @if($isAllMonth)
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach($yearlyMonthsData as $mItem)
                <a href="{{ route('calendar.index', ['department_id' => $navDeptParam, 'month' => $mItem['month'], 'year' => $year]) }}"
                   class="card-k3 group block p-4 transition hover:border-beva-400 hover:shadow-md dark:hover:border-beva-500">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                        <h3 class="text-sm font-extrabold text-slate-900 group-hover:text-beva-600 dark:text-white dark:group-hover:text-beva-300">
                            {{ $mItem['month_name'] }} {{ $year }}
                        </h3>
                        <div class="flex items-center gap-2 text-[11px] font-bold">
                            <span class="text-emerald-600 dark:text-emerald-400">{{ $mItem['kpi']['ok'] }} OK</span>
                            @if($mItem['kpi']['env_issue'] > 0)
                                <span class="text-orange-600 dark:text-orange-400">{{ $mItem['kpi']['env_issue'] }} Env</span>
                            @endif
                            @if($mItem['kpi']['k3_issue'] > 0)
                                <span class="rounded bg-red-100 px-1.5 py-0.5 text-red-700 dark:bg-red-900/60 dark:text-red-300">{{ $mItem['kpi']['k3_issue'] }} K3</span>
                            @endif
                        </div>
                    </div>

                    <div class="mt-2.5 grid grid-cols-7 gap-1 text-center text-[10px] font-bold text-slate-400">
                        <span>M</span><span>S</span><span>S</span><span>R</span><span>K</span><span>J</span><span>S</span>
                    </div>
                    <div class="mt-1 grid grid-cols-7 gap-1">
                        @for($b = 0; $b < $mItem['start_day_of_week']; $b++)
                            <div></div>
                        @endfor
                        @foreach($mItem['days'] as $md)
                            @php
                                $miniColor = match ($md['status']) {
                                    'ok' => 'bg-emerald-500 text-white',
                                    'env_issue' => 'bg-orange-500 text-white',
                                    'k3_issue' => 'bg-red-600 text-white font-black',
                                    default => 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400',
                                };
                            @endphp
                            <div class="flex h-6 w-full items-center justify-center rounded-full text-[10px] font-bold {{ $miniColor }} {{ $md['is_today'] ? 'ring-2 ring-beva-500' : '' }}"
                                 title="{{ $md['date'] }}{{ $md['incidents_count'] > 0 ? ' ('.$md['incidents_count'].' kejadian)' : '' }}">
                                {{ $md['day'] }}
                            </div>
                        @endforeach
                    </div>
                </a>
            @endforeach
        </div>
    @else
    <div class="card-k3 p-4 sm:p-6">
        <div class="grid grid-cols-7 gap-1 sm:gap-3 text-center">
            @foreach(['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'] as $idx => $dayHeader)
                <div class="pb-2 text-xs sm:text-sm font-extrabold uppercase tracking-wider {{ $idx === 0 ? 'text-red-500 dark:text-red-400' : ($idx === 6 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400') }}">
                    {{ $dayHeader }}
                </div>
            @endforeach
        </div>

        <div class="mt-1 grid grid-cols-7 gap-y-3 gap-x-1 sm:gap-4">
            <template x-for="blank in calendar.start_day_of_week" :key="'blank-' + blank">
                <div class="flex items-center justify-center"></div>
            </template>

            <template x-for="dayObj in calendar.days" :key="dayObj.date">
                <div class="flex flex-col items-center justify-center">
                    <button type="button"
                            @click="handleDateClick(dayObj)"
                            :disabled="busyDate === dayObj.date"
                            class="group relative flex h-11 w-11 sm:h-16 sm:w-16 md:h-20 md:w-20 flex-col items-center justify-center rounded-full font-extrabold transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-beva-500 focus:ring-offset-2 active:scale-95 dark:focus:ring-offset-slate-900"
                            :class="[
                                circleColorClass(dayObj),
                                dayObj.is_today ? 'ring-4 ring-beva-500/40 ring-offset-2 dark:ring-offset-slate-900' : '',
                                highlightDate === dayObj.date ? 'date-highlight-pulse ring-4 ring-beva-600 ring-offset-2 dark:ring-offset-slate-900' : '',
                                busyDate === dayObj.date ? 'opacity-60 cursor-wait' : 'cursor-pointer shadow-sm hover:shadow-md hover:scale-105'
                            ]"
                            :title="dayObj.formatted_date + ' — ' + (dayObj.record ? (dayObj.record.status_label + (dayObj.record.incidents_count > 0 ? ' (' + dayObj.record.incidents_count + ' kejadian)' : '')) : 'Belum Diisi')">

                        <!-- Date Number -->
                        <span class="text-base sm:text-xl md:text-2xl leading-none" x-text="dayObj.day"></span>

                        <!-- Mini Status Label on Desktop -->
                        <span class="mt-0.5 hidden sm:block text-[10px] font-bold uppercase tracking-tight opacity-90"
                              x-text="isAllMode ? `${dayObj.reported_count ?? 0}/${dayObj.total_departments ?? 13}` : shortStatusText(dayObj)"></span>

                        <!-- Multi-Incident Count Badge (Top-Right) when incidents_count > 1 (or > 0 in ALL mode) -->
                        <span x-show="dayObj.record && ((isAllMode && dayObj.record.incidents_count > 0) || dayObj.record.incidents_count > 1)"
                              x-cloak
                              x-text="dayObj.record?.incidents_count"
                              class="absolute -right-1 -top-1 flex h-5 min-w-[20px] sm:h-6 sm:min-w-[24px] items-center justify-center rounded-full bg-amber-400 px-1 text-[10px] sm:text-xs font-black text-slate-950 shadow-md ring-2 ring-white dark:ring-slate-900"
                              :title="`${dayObj.record?.incidents_count} kejadian tercatat pada tanggal ini`"></span>

                        <!-- Small Notes Indicator Dot (only when <= 1 incident and has record notes) -->
                        <span x-show="dayObj.record && dayObj.record.incidents_count <= 1 && dayObj.record.notes"
                              x-cloak
                              class="absolute right-0.5 top-0.5 h-2.5 w-2.5 rounded-full bg-white ring-2 ring-slate-900/30"
                              title="Memiliki catatan"></span>

                        <!-- Small Camera Icon Badge (Bottom-Right) if photo exists -->
                        <span x-show="dayObj.record && dayObj.record.has_photo"
                              x-cloak
                              class="absolute -bottom-0.5 -right-0.5 flex h-5 w-5 sm:h-6 sm:w-6 items-center justify-center rounded-full bg-slate-900 text-white shadow ring-2 ring-white dark:bg-slate-700 dark:ring-slate-900"
                              title="Memiliki lampiran foto bukti">
                            <svg class="h-3 w-3 sm:h-3.5 sm:w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </span>
                    </button>

                    <!-- Today Tag -->
                    <span x-show="dayObj.is_today"
                          class="mt-1 rounded bg-beva-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-beva-700 dark:bg-beva-900/60 dark:text-beva-200">
                        Hari Ini
                    </span>
                </div>
            </template>
        </div>
    </div>
    @endif

    <!-- Cross-Department Monthly Summary -->
    <div class="card-k3 p-4 sm:p-5">
        <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 dark:text-white">Ringkasan Lintas Departemen — {{ $periodHeading }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Klik kartu departemen untuk berpindah ke kalender departemen tersebut.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('export.calendar', ['month' => $effectiveMonth, 'year' => $year, 'format' => 'pdf']) }}"
                   class="text-xs font-bold text-red-600 hover:underline dark:text-red-400">
                    Unduh Rekap Semua Departemen (.pdf) &rarr;
                </a>
                <a href="{{ route('export.calendar', ['month' => $effectiveMonth, 'year' => $year, 'format' => 'excel']) }}"
                   class="text-xs font-bold text-beva-600 hover:underline dark:text-beva-200">
                    Unduh Rekap Semua Departemen (.xls) &rarr;
                </a>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
            @foreach($deptMonthlySummary as $item)
                <a href="{{ route('calendar.index', ['department_id' => $item['id'], 'month' => $isAllMonth ? 'all' : $month, 'year' => $year]) }}"
                   class="rounded-xl border p-3 transition hover:border-beva-400 hover:shadow-sm {{ $selectedDepartment && $selectedDepartment->id === $item['id'] ? 'border-beva-500 bg-beva-50/50 ring-1 ring-beva-500 dark:bg-beva-900/30 dark:border-beva-400' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-800/60' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold text-slate-900 dark:text-white">{{ $item['code'] }}</span>
                        @if($item['k3_issue'] > 0)
                            <span class="h-2.5 w-2.5 rounded-full bg-red-600" title="Ada Isu K3"></span>
                        @elseif($item['env_issue'] > 0)
                            <span class="h-2.5 w-2.5 rounded-full bg-orange-500" title="Ada Isu Lingkungan"></span>
                        @elseif($item['ok'] > 0)
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" title="Semua OK"></span>
                        @else
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-300 dark:bg-slate-600" title="Belum Diisi"></span>
                        @endif
                    </div>
                    <div class="mt-0.5 truncate text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ $item['name'] }}</div>
                    <div class="mt-2 flex items-center gap-2 text-[11px] font-bold">
                        <span class="text-emerald-600 dark:text-emerald-400" title="Hari OK">{{ $item['ok'] }} OK</span>
                        <span class="text-orange-600 dark:text-orange-400" title="Kejadian Lingkungan">{{ $item['env_issue'] }} Env</span>
                        <span class="text-red-600 dark:text-red-400" title="Kejadian K3">{{ $item['k3_issue'] }} K3</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- MODAL MULTI-KEJADIAN TANGGAL (TAB STATUS HARI INI + DAFTAR KEJADIAN)    -->
    <!-- ======================================================================= -->
    <div x-show="modalOpen"
         x-cloak
         @keydown.escape.window="if(modalOpen) closeModal()"
         class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/70 p-0 sm:p-4 backdrop-blur-xs"
         x-transition.opacity>
        <div @click.away="closeModal()"
             class="max-h-[94vh] w-full max-w-2xl overflow-y-auto rounded-t-3xl sm:rounded-2xl bg-white shadow-2xl dark:border dark:border-slate-800 dark:bg-slate-900">
            <!-- Modal Header -->
            <div class="sticky top-0 z-10 border-b border-slate-100 bg-white px-5 pt-4 pb-3 dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 text-[11px] font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200"
                                  x-text="`${departmentCode} — ${departmentName}`"></span>
                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                  :class="overallStatusBadgeClass()"
                                  x-text="selectedDay?.record ? selectedDay.record.status_label : 'Belum Diisi'"></span>
                        </div>
                        <h3 class="mt-1 text-lg font-extrabold text-slate-900 dark:text-white" x-text="selectedDay?.formatted_date"></h3>
                    </div>
                    <button type="button" @click="closeModal()"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- 2 Tabs Navigation -->
                <div class="mt-3 grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1 dark:bg-slate-800">
                    <button type="button"
                            @click="activeTab = 'status'; showIncidentForm = false; errorMessage = '';"
                            class="rounded-lg px-3 py-2 text-xs font-bold transition"
                            :class="activeTab === 'status' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'">
                        1. Status Hari Ini
                    </button>
                    <button type="button"
                            @click="activeTab = 'incidents'; errorMessage = '';"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-bold transition"
                            :class="activeTab === 'incidents' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'">
                        <span>2. Daftar Kejadian</span>
                        <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full px-1.5 text-[10px] font-extrabold"
                              :class="currentIncidents().length > 0 ? 'bg-red-600 text-white' : 'bg-slate-200 text-slate-600 dark:bg-slate-700 dark:text-slate-300'"
                              x-text="currentIncidents().length"></span>
                    </button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="space-y-5 p-5">
                <!-- Server / Client Error Banner -->
                <div x-show="errorMessage" x-cloak class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-semibold text-red-700 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300" x-text="errorMessage"></div>

                <!-- ========================================================= -->
                <!-- TAB 1: STATUS HARI INI (SET OK HIJAU / RESET)             -->
                <!-- ========================================================= -->
                <div x-show="activeTab === 'status'" class="space-y-4">
                    <!-- Jika sudah ada kejadian tercatat, kunci set OK -->
                    <template x-if="currentIncidents().length > 0">
                        <div class="rounded-2xl border border-amber-200 bg-amber-50/80 p-4 dark:border-amber-800/70 dark:bg-amber-950/30">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                </span>
                                <div class="flex-1 text-xs">
                                    <div class="font-extrabold text-amber-900 dark:text-amber-200">
                                        Status Harian Otomatis (<span x-text="selectedDay?.record?.status_label"></span>)
                                    </div>
                                    <p class="mt-1 text-amber-800 dark:text-amber-300/90">
                                        Terdapat <strong x-text="currentIncidents().length"></strong> kejadian tercatat pada tanggal ini. Tombol set <strong>OK (Hijau)</strong> dinonaktifkan otomatis agar riwayat temuan tetap akurat. Hapus semua kejadian pada tab <em>Daftar Kejadian</em> jika ingin mengembalikan ke OK.
                                    </p>
                                    <button type="button"
                                            @click="activeTab = 'incidents'"
                                            class="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-amber-700">
                                        Lihat Daftar Kejadian &rarr;
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Form Set OK (Aktif jika belum ada kejadian) -->
                    <template x-if="currentIncidents().length === 0">
                        <form @submit.prevent="submitOkStatus()" class="space-y-4">
                            <div class="rounded-2xl border-2 border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-800/70 dark:bg-emerald-950/30">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <div class="text-sm font-extrabold text-emerald-900 dark:text-emerald-200">Set Status OK / Aman (Hijau)</div>
                                        <div class="text-xs text-emerald-700 dark:text-emerald-300/80">Kondisi kerja aman, nihil temuan K3 maupun lingkungan pada tanggal ini.</div>
                                    </div>
                                </div>

                                <div class="mt-4">
                                    <label for="ok_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                        Catatan Harian (Opsional)
                                    </label>
                                    <textarea id="ok_notes"
                                              rows="2"
                                              x-model="okForm.notes"
                                              :disabled="!canEdit"
                                              placeholder="Contoh: Patroli harian selesai, area kerja bersih & APD lengkap..."
                                              class="form-input-k3 mt-1.5"></textarea>
                                </div>

                                <div x-show="canEdit" class="mt-4 flex flex-wrap items-center gap-2">
                                    <button type="submit"
                                            :disabled="saving"
                                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 disabled:opacity-50">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span x-show="!saving">Simpan Status OK (Hijau)</span>
                                        <span x-show="saving" x-cloak>Menyimpan...</span>
                                    </button>
                                    <button type="button"
                                            @click="openAddIncidentForm()"
                                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-orange-300 bg-white px-3.5 py-2 text-xs sm:text-sm font-bold text-orange-700 transition hover:bg-orange-50 dark:border-orange-700 dark:bg-slate-800 dark:text-orange-300 dark:hover:bg-orange-950/40">
                                        + Ada Kejadian K3 / Lingkungan?
                                    </button>
                                </div>
                            </div>
                        </form>
                    </template>

                    <!-- Audit Trail Info -->
                    <div x-show="selectedDay?.record" x-cloak class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[11px] text-slate-500 space-y-0.5 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-400">
                        <div>
                            <strong class="dark:text-slate-300">Dibuat oleh:</strong> <span x-text="selectedDay?.record?.created_by_name || '-'"></span>
                            (<span x-text="selectedDay?.record?.created_at || '-'"></span>)
                        </div>
                        <div>
                            <strong class="dark:text-slate-300">Diubah terakhir:</strong> <span x-text="selectedDay?.record?.updated_by_name || '-'"></span>
                            (<span x-text="selectedDay?.record?.updated_at || '-'"></span>)
                        </div>
                    </div>

                    <!-- Footer Tab 1 -->
                    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
                        <div>
                            <button type="button"
                                    x-show="canEdit && selectedDay?.record"
                                    :disabled="saving"
                                    @click="resetRecord()"
                                    class="w-full sm:w-auto rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-bold text-red-700 transition hover:bg-red-100 disabled:opacity-50 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300 dark:hover:bg-red-900/50">
                                Reset Tanggal (Kosongkan)
                            </button>
                        </div>
                        <button type="button" @click="closeModal()" class="btn-secondary">
                            Tutup
                        </button>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- TAB 2: DAFTAR KEJADIAN TERCATAT + FORM TAMBAH/EDIT        -->
                <!-- ========================================================= -->
                <div x-show="activeTab === 'incidents'" class="space-y-4">
                    <!-- Header Action Bar -->
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h4 class="text-sm font-extrabold text-slate-900 dark:text-white">
                                Daftar Kejadian Tercatat (<span x-text="currentIncidents().length"></span>)
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Anda dapat mencatat beberapa kejadian K3 / Lingkungan dalam satu hari yang sama.
                            </p>
                        </div>
                        <button type="button"
                                x-show="canEdit && !showIncidentForm"
                                @click="openAddIncidentForm()"
                                class="btn-primary text-xs whitespace-nowrap">
                            + Tambah Kejadian Baru
                        </button>
                    </div>

                    <!-- INLINE FORM: TAMBAH / EDIT KEJADIAN -->
                    <div x-show="showIncidentForm && canEdit"
                         x-cloak
                         x-transition
                         class="rounded-2xl border-2 border-beva-200 bg-slate-50 p-4 dark:border-beva-800 dark:bg-slate-800/70">
                        <div class="mb-3 flex items-center justify-between">
                            <h5 class="text-sm font-extrabold text-slate-900 dark:text-white"
                                x-text="editingIncidentId ? 'Edit Kejadian #' + editingIncidentId : 'Tambah Kejadian Baru'"></h5>
                            <button type="button"
                                    @click="cancelIncidentForm()"
                                    class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                                Batal
                            </button>
                        </div>

                        <form @submit.prevent="submitIncident()" class="space-y-4">
                            <!-- Kategori Oranye / Merah -->
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kategori Kejadian</label>
                                <div class="mt-1.5 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    <button type="button"
                                            @click="incidentForm.category = 'env_issue'; incidentForm.k3_category = '';"
                                            class="flex items-center gap-3 rounded-xl border-2 p-3 text-left transition"
                                            :class="incidentForm.category === 'env_issue' ? 'border-orange-500 bg-orange-50 ring-2 ring-orange-500/20 dark:bg-orange-950/50' : 'border-slate-200 bg-white hover:border-orange-300 dark:border-slate-700 dark:bg-slate-900'">
                                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-orange-500 text-white">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                            </svg>
                                        </span>
                                        <div>
                                            <div class="text-xs font-extrabold text-slate-900 dark:text-white">Isu Lingkungan (Oranye)</div>
                                            <div class="text-[11px] font-semibold text-orange-700 dark:text-orange-400">Foto WAJIB • Alert</div>
                                        </div>
                                    </button>

                                    <button type="button"
                                            @click="incidentForm.category = 'k3_issue'"
                                            class="flex items-center gap-3 rounded-xl border-2 p-3 text-left transition"
                                            :class="incidentForm.category === 'k3_issue' ? 'border-red-600 bg-red-50 ring-2 ring-red-500/20 dark:bg-red-950/50' : 'border-slate-200 bg-white hover:border-red-300 dark:border-slate-700 dark:bg-slate-900'">
                                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-red-600 text-white">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                                        <div>
                                            <div class="text-xs font-extrabold text-slate-900 dark:text-white">Isu K3 (Merah)</div>
                                            <div class="text-[11px] font-semibold text-red-700 dark:text-red-400">Foto WAJIB • Prioritas</div>
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <!-- Kategori Tingkat Keparahan Kecelakaan K3 (Muncul khusus saat Isu K3 dipilih) -->
                            <div x-show="incidentForm.category === 'k3_issue'"
                                 x-cloak
                                 x-transition
                                 class="rounded-xl border border-red-200 bg-red-50/70 p-3.5 dark:border-red-900/70 dark:bg-red-950/30">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="inc_k3_category" class="block text-xs font-bold uppercase tracking-wider text-red-800 dark:text-red-300">
                                        Kategori Kecelakaan K3 (Tingkat Keparahan) <span class="text-red-600">*</span>
                                    </label>
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700 dark:bg-red-900/60 dark:text-red-300">Wajib untuk Isu K3</span>
                                </div>
                                <select id="inc_k3_category"
                                        x-model="incidentForm.k3_category"
                                        :required="incidentForm.category === 'k3_issue'"
                                        class="form-input-k3 mt-2 border-red-300 focus:border-red-500 focus:ring-red-500 dark:border-red-800">
                                    <option value="">-- Pilih Kategori Kecelakaan K3 --</option>
                                    @foreach($k3Categories as $k3Code => $k3Label)
                                        <option value="{{ $k3Code }}">{{ $k3Label }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1.5 text-[11px] text-red-700/80 dark:text-red-300/80">
                                    Tingkat keparahan akan dicantumkan pada notifikasi WhatsApp, Email, Rekap Log, dan Laporan PDF/Excel/CSV.
                                </p>
                            </div>

                            <!-- Jam Kejadian & Lokasi -->
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="inc_time" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        Jam Kejadian (Opsional)
                                    </label>
                                    <input id="inc_time"
                                           type="time"
                                           x-model="incidentForm.incident_time"
                                           class="form-input-k3 mt-1">
                                </div>
                                <div>
                                    <label for="inc_location" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        Lokasi / Area Spesifik
                                    </label>
                                    <input id="inc_location"
                                           type="text"
                                           x-model="incidentForm.location"
                                           maxlength="150"
                                           placeholder="Contoh: Mesin TRT / Gudang B3 / Line 2"
                                           class="form-input-k3 mt-1">
                                </div>
                            </div>

                            <!-- Catatan Kejadian (Wajib) -->
                            <div>
                                <label for="inc_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                    Kronologi / Catatan Kejadian <span class="text-red-500">*</span>
                                </label>
                                <textarea id="inc_notes"
                                          rows="3"
                                          required
                                          x-model="incidentForm.notes"
                                          placeholder="Jelaskan kronologi kejadian, potensi bahaya, atau tindakan perbaikan awal..."
                                          class="form-input-k3 mt-1"></textarea>
                            </div>

                            <!-- Upload Foto Bukti WAJIB -->
                            <div class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">Foto Bukti Kejadian</span>
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-[10px] font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300">
                                        WAJIB ADA FOTO
                                    </span>
                                </div>

                                <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-beva-300 bg-white px-3 py-2 text-xs font-bold text-beva-700 shadow-sm transition hover:bg-beva-50 dark:border-beva-700 dark:bg-slate-800 dark:text-beva-200 dark:hover:bg-slate-700">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                        <span>Ambil Foto (Kamera)</span>
                                        <input x-ref="incCameraInput"
                                               type="file"
                                               accept="image/*"
                                               capture="environment"
                                               class="hidden"
                                               @change="handleIncidentFileSelect($event)">
                                    </label>

                                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 shadow-sm transition hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Pilih dari Galeri / File</span>
                                        <input x-ref="incGalleryInput"
                                               type="file"
                                               accept="image/*"
                                               class="hidden"
                                               @change="handleIncidentFileSelect($event)">
                                    </label>
                                </div>

                                <div x-show="compressing" x-cloak class="mt-2.5 rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                    Mengompresi gambar (maks. 1200px, JPEG 80%)...
                                </div>

                                <div x-show="effectiveIncidentPhotoUrl()" x-cloak class="mt-3">
                                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                        <img :src="effectiveIncidentPhotoUrl()"
                                             alt="Pratinjau Foto Bukti"
                                             @click="window.openK3Lightbox(effectiveIncidentPhotoUrl(), `${departmentCode} • ${selectedDay?.formatted_date}`)"
                                             class="max-h-48 w-full cursor-zoom-in object-cover">
                                        <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-50 px-3 py-2 text-[11px] dark:bg-slate-800">
                                            <span class="text-slate-500 dark:text-slate-400" x-text="compressionInfo || 'Foto bukti tersimpan'"></span>
                                            <button type="button"
                                                    @click="window.openK3Lightbox(effectiveIncidentPhotoUrl(), `${departmentCode} • ${selectedDay?.formatted_date}`)"
                                                    class="rounded-md bg-slate-900 px-2 py-1 font-bold text-white hover:bg-slate-700 dark:bg-slate-700">
                                                Perbesar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div x-show="!effectiveIncidentPhotoUrl() && !compressing"
                                     class="mt-2.5 rounded-xl border border-dashed border-red-300 bg-red-50/50 px-3 py-4 text-center text-xs font-medium text-red-600 dark:border-red-800 dark:bg-red-950/20 dark:text-red-400">
                                    Foto bukti wajib dilampirkan sebelum menyimpan kejadian.
                                </div>
                            </div>

                            <!-- Form Submit Actions -->
                            <div class="flex items-center justify-end gap-2 pt-1">
                                <button type="button" @click="cancelIncidentForm()" class="btn-secondary text-xs">
                                    Batal
                                </button>
                                <button type="submit"
                                        :disabled="saving || compressing || isIncidentPhotoMissing() || isK3CategoryMissing() || !incidentForm.notes.trim()"
                                        class="btn-primary text-xs">
                                    <span x-show="!saving" x-text="editingIncidentId ? 'Simpan Perubahan' : 'Simpan Kejadian & Kirim Alert'"></span>
                                    <span x-show="saving" x-cloak>Menyimpan...</span>
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- LIST KARTU KEJADIAN -->
                    <div class="space-y-3">
                        <template x-for="(inc, idx) in currentIncidents()" :key="inc.id">
                            <div class="rounded-2xl border p-3.5 transition dark:bg-slate-800/50"
                                 :class="inc.category === 'k3_issue' ? 'border-red-200 bg-red-50/30 dark:border-red-900/70' : 'border-orange-200 bg-orange-50/30 dark:border-orange-900/70'">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                    <!-- Photo Thumbnail -->
                                    <div class="flex-shrink-0">
                                        <template x-if="inc.photo_url">
                                            <img :src="inc.photo_url"
                                                 :alt="`Foto kejadian #${inc.id}`"
                                                 @click="window.openK3Lightbox(inc.photo_url, `${departmentCode} • ${selectedDay?.formatted_date}${inc.incident_time ? ' ' + inc.incident_time : ''} (${inc.category_alert_label})`)"
                                                 class="h-24 w-full sm:h-20 sm:w-20 cursor-zoom-in rounded-xl border border-slate-200 object-cover shadow-sm transition hover:scale-105 dark:border-slate-700">
                                        </template>
                                        <template x-if="!inc.photo_url">
                                            <div class="flex h-20 w-20 items-center justify-center rounded-xl border border-dashed border-slate-300 text-[11px] text-slate-400 dark:border-slate-700">
                                                No Foto
                                            </div>
                                        </template>
                                    </div>

                                    <!-- Detail Kejadian -->
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span x-show="inc.department_code"
                                                      class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-[11px] font-extrabold text-beva-800 dark:bg-beva-900/60 dark:text-beva-200"
                                                      x-text="inc.department_code"></span>
                                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                                      :class="inc.category === 'k3_issue' ? 'bg-red-100 text-red-700 dark:bg-red-900/60 dark:text-red-300' : 'bg-orange-100 text-orange-700 dark:bg-orange-900/60 dark:text-orange-300'">
                                                    <span class="h-1.5 w-1.5 rounded-full" :class="inc.category === 'k3_issue' ? 'bg-red-600' : 'bg-orange-500'"></span>
                                                    <span x-text="inc.category === 'k3_issue' ? 'Isu K3 (Merah)' : 'Isu Lingkungan (Oranye)'"></span>
                                                </span>
                                                <span x-show="inc.k3_category_label"
                                                      class="inline-flex items-center rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-extrabold text-white shadow-xs"
                                                      x-text="inc.k3_category_label"></span>
                                                <span x-show="inc.incident_time"
                                                      class="inline-flex items-center rounded-md bg-slate-200/80 px-2 py-0.5 text-[11px] font-bold text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                                      x-text="`⏰ ${inc.incident_time} WIB`"></span>
                                                <span x-show="inc.location"
                                                      class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                                      x-text="`📍 ${inc.location}`"></span>
                                            </div>

                                            <!-- Edit & Delete Buttons -->
                                            <div x-show="canEdit" class="flex flex-wrap items-center gap-1.5">
                                                <a x-show="inc.category === 'k3_issue'"
                                                   :href="`${accidentCreateUrl}?safety_incident_id=${inc.id}`"
                                                   class="rounded-lg border border-beva-200 bg-beva-50 px-2.5 py-1 text-[11px] font-bold text-beva-700 hover:bg-beva-100 dark:border-beva-800 dark:bg-beva-950/50 dark:text-beva-200"
                                                   title="Buat Laporan Kecelakaan Kerja (BM-F-WM-12 R02) dari kejadian ini">
                                                    Buat LKK
                                                </a>
                                                <button type="button"
                                                        @click="openEditIncidentForm(inc)"
                                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                                    Edit
                                                </button>
                                                <button type="button"
                                                        :disabled="saving"
                                                        @click="deleteIncident(inc)"
                                                        class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-[11px] font-bold text-red-600 hover:bg-red-50 disabled:opacity-50 dark:border-red-900 dark:bg-slate-800 dark:text-red-400 dark:hover:bg-red-950/50">
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>

                                        <p class="mt-2 text-xs sm:text-sm text-slate-800 whitespace-pre-line dark:text-slate-200" x-text="inc.notes"></p>

                                        <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                                            <span>Pelapor: <strong class="text-slate-600 dark:text-slate-300" x-text="inc.created_by_name || '-'"></strong></span>
                                            <span x-text="inc.updated_at || inc.created_at || ''"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <!-- Empty Incidents State -->
                        <div x-show="currentIncidents().length === 0 && currentAccidentReports().length === 0 && !showIncidentForm"
                             class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-8 text-center dark:border-slate-700 dark:bg-slate-800/40">
                            <p class="text-sm font-semibold text-slate-600 dark:text-slate-300">Belum ada kejadian K3 / Lingkungan tercatat pada tanggal ini.</p>
                            <p class="mt-1 text-xs text-slate-400">Klik tombol <strong>+ Tambah Kejadian Baru</strong> di atas untuk melaporkan temuan lengkap dengan foto bukti.</p>
                        </div>

                        <!-- LAPORAN KECELAKAAN KERJA (BM-F-WM-12 R02) TERKAIT TANGGAL INI -->
                        <div x-show="currentAccidentReports().length > 0" x-cloak class="mt-4 space-y-2.5 border-t border-slate-200 pt-4 dark:border-slate-800">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-extrabold uppercase tracking-wider text-red-700 dark:text-red-400">
                                    Laporan Kecelakaan Kerja (BM-F-WM-12 R02)
                                </span>
                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300"
                                      x-text="`${currentAccidentReports().length} laporan`"></span>
                            </div>

                            <template x-for="rep in currentAccidentReports()" :key="'lkk-' + rep.id">
                                <div class="rounded-2xl border border-red-200 bg-red-50/50 p-3.5 dark:border-red-900/70 dark:bg-red-950/30">
                                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                                        <template x-if="rep.photo_url">
                                            <img :src="rep.photo_url"
                                                 :alt="`Foto ${rep.report_number}`"
                                                 @click="window.openK3Lightbox(rep.photo_url, `${rep.report_number} • ${rep.category_label}`)"
                                                 class="h-20 w-full sm:h-16 sm:w-16 flex-shrink-0 cursor-zoom-in rounded-xl border border-red-200 object-cover dark:border-red-900">
                                        </template>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span x-show="rep.department_code"
                                                      class="rounded-md bg-beva-100 px-2 py-0.5 text-[10px] font-extrabold text-beva-800 dark:bg-beva-900/60 dark:text-beva-200"
                                                      x-text="rep.department_code"></span>
                                                <span class="rounded-md bg-red-600 px-2 py-0.5 text-[10px] font-extrabold text-white"
                                                      x-text="rep.category_label"></span>
                                                <span class="rounded-md bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                                      x-text="rep.classification_label"></span>
                                                <span class="font-mono text-[10px] font-bold text-slate-500 dark:text-slate-400"
                                                      x-text="rep.report_number"></span>
                                            </div>
                                            <div class="mt-1.5 text-xs font-bold text-slate-900 dark:text-white">
                                                Korban: <span x-text="rep.victim_name"></span>
                                                <span class="font-normal text-slate-500 dark:text-slate-400" x-show="rep.area_location" x-text="` • 📍 ${rep.area_location}`"></span>
                                                <span class="font-normal text-slate-500 dark:text-slate-400" x-show="rep.incident_time" x-text="` • ⏰ ${rep.incident_time} WIB`"></span>
                                            </div>
                                            <p class="mt-1 text-xs text-slate-700 line-clamp-3 dark:text-slate-300" x-text="rep.chronology"></p>
                                            <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                                <a :href="rep.show_url"
                                                   class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-[11px] font-bold text-white shadow-xs transition hover:bg-red-700">
                                                    Lihat Form BM-F-WM-12 R02 &rarr;
                                                </a>
                                                <a :href="rep.print_url"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 rounded-lg border border-red-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-red-700 transition hover:bg-red-50 dark:border-red-800 dark:bg-slate-900 dark:text-red-300 dark:hover:bg-red-950/50">
                                                    Cetak PDF
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Footer Tab 2 -->
                    <div class="flex items-center justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button type="button" @click="closeModal()" class="btn-secondary">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function k3CalendarApp(config) {
    return {
        calendar: config.initialCalendar,
        kpi: config.initialCalendar.kpi,
        isAllMode: !!config.isAllMode,
        departmentId: config.departmentId,
        departmentCode: config.departmentCode,
        departmentName: config.departmentName,
        canEdit: config.canEdit,
        highlightDate: config.highlightDate,
        accidentCreateUrl: config.accidentCreateUrl,
        quickMode: false,
        busyDate: null,

        // Modal state
        modalOpen: false,
        activeTab: 'status', // 'status' | 'incidents'
        selectedDay: null,
        saving: false,
        compressing: false,
        errorMessage: '',
        compressionInfo: '',

        // Tab 1 (OK Status) Form
        okForm: {
            notes: '',
        },

        // Tab 2 (Multi-Incident) Form
        showIncidentForm: false,
        editingIncidentId: null,
        incidentForm: {
            category: 'k3_issue',
            k3_category: '',
            incident_time: '',
            location: '',
            notes: '',
            photoFile: null,
            previewUrl: null,
            existingPhotoUrl: null,
        },

        init() {
            if (this.highlightDate) {
                const target = this.calendar.days.find(d => d.date === this.highlightDate);
                if (target) {
                    setTimeout(() => this.openModal(target), 350);
                }
            }
        },

        currentIncidents() {
            return this.selectedDay?.record?.incidents || [];
        },

        currentAccidentReports() {
            return this.selectedDay?.accident_reports || [];
        },

        circleColorClass(dayObj) {
            if (!dayObj.record) {
                return 'bg-slate-200/80 text-slate-700 hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700';
            }
            const status = dayObj.record.overall_status || dayObj.record.status;
            switch (status) {
                case 'ok':
                    return 'bg-emerald-500 text-white hover:bg-emerald-600';
                case 'env_issue':
                    return 'bg-orange-500 text-white hover:bg-orange-600';
                case 'k3_issue':
                    return 'bg-red-600 text-white hover:bg-red-700';
                default:
                    return 'bg-slate-200/80 text-slate-700 hover:bg-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700';
            }
        },

        overallStatusBadgeClass() {
            const status = this.selectedDay?.record?.overall_status || this.selectedDay?.record?.status;
            if (status === 'k3_issue') return 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300';
            if (status === 'env_issue') return 'bg-orange-100 text-orange-700 dark:bg-orange-900/50 dark:text-orange-300';
            if (status === 'ok') return 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300';
            return 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300';
        },

        shortStatusText(dayObj) {
            if (!dayObj.record) return 'Kosong';
            const status = dayObj.record.overall_status || dayObj.record.status;
            switch (status) {
                case 'ok': return 'OK';
                case 'env_issue': return 'Lingk.';
                case 'k3_issue': return 'K3';
                default: return '';
            }
        },

        async handleDateClick(dayObj) {
            if (this.quickMode && this.canEdit) {
                await this.runQuickCycle(dayObj);
                return;
            }
            this.openModal(dayObj);
        },

        async runQuickCycle(dayObj) {
            this.busyDate = dayObj.date;
            try {
                const res = await window.axios.post(config.quickCycleUrl, {
                    department_id: this.departmentId,
                    record_date: dayObj.date,
                });

                if (res.data.open_modal) {
                    window.showK3Toast(res.data.message, 'warning');
                    this.openModal(dayObj);
                    return;
                }

                dayObj.record = res.data.record;
                this.kpi = res.data.kpi;
                window.showK3Toast(res.data.message, 'success');
            } catch (err) {
                const msg = err.response?.data?.message || 'Gagal memperbarui status cepat.';
                window.showK3Toast(msg, 'error');
            } finally {
                this.busyDate = null;
            }
        },

        openModal(dayObj) {
            this.selectedDay = dayObj;
            this.errorMessage = '';
            this.showIncidentForm = false;
            this.editingIncidentId = null;
            this.resetIncidentFormFields();

            this.okForm.notes = dayObj.record?.notes || '';
            // Jika sudah ada kejadian atau laporan kecelakaan kerja tercatat, langsung tampilkan tab Daftar Kejadian
            this.activeTab = ((dayObj.record?.incidents?.length || 0) > 0 || (dayObj.accident_reports?.length || 0) > 0)
                ? 'incidents'
                : 'status';
            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
            this.showIncidentForm = false;
            this.editingIncidentId = null;
            this.revokeIncidentPreviewUrl();
        },

        openAddIncidentForm() {
            this.activeTab = 'incidents';
            this.editingIncidentId = null;
            this.errorMessage = '';
            this.resetIncidentFormFields();
            this.showIncidentForm = true;
        },

        openEditIncidentForm(inc) {
            this.activeTab = 'incidents';
            this.editingIncidentId = inc.id;
            this.errorMessage = '';
            this.revokeIncidentPreviewUrl();
            this.compressionInfo = '';
            this.incidentForm = {
                category: inc.category,
                k3_category: inc.k3_category || '',
                incident_time: inc.incident_time || '',
                location: inc.location || '',
                notes: inc.notes || '',
                photoFile: null,
                previewUrl: null,
                existingPhotoUrl: inc.photo_url || null,
            };
            if (this.$refs.incCameraInput) this.$refs.incCameraInput.value = '';
            if (this.$refs.incGalleryInput) this.$refs.incGalleryInput.value = '';
            this.showIncidentForm = true;
        },

        cancelIncidentForm() {
            this.showIncidentForm = false;
            this.editingIncidentId = null;
            this.errorMessage = '';
            this.resetIncidentFormFields();
        },

        resetIncidentFormFields() {
            this.revokeIncidentPreviewUrl();
            this.compressionInfo = '';
            this.incidentForm = {
                category: 'k3_issue',
                k3_category: '',
                incident_time: '',
                location: '',
                notes: '',
                photoFile: null,
                previewUrl: null,
                existingPhotoUrl: null,
            };
            if (this.$refs.incCameraInput) this.$refs.incCameraInput.value = '';
            if (this.$refs.incGalleryInput) this.$refs.incGalleryInput.value = '';
        },

        revokeIncidentPreviewUrl() {
            if (this.incidentForm?.previewUrl) {
                URL.revokeObjectURL(this.incidentForm.previewUrl);
                this.incidentForm.previewUrl = null;
            }
        },

        effectiveIncidentPhotoUrl() {
            return this.incidentForm.previewUrl || this.incidentForm.existingPhotoUrl || null;
        },

        isIncidentPhotoMissing() {
            return !this.effectiveIncidentPhotoUrl();
        },

        isK3CategoryMissing() {
            return this.incidentForm.category === 'k3_issue' && !this.incidentForm.k3_category;
        },

        async handleIncidentFileSelect(event) {
            const file = event.target.files?.[0];
            if (!file) return;

            this.errorMessage = '';
            this.compressing = true;
            try {
                const result = await window.compressK3Image(file, 1200, 0.8);
                this.revokeIncidentPreviewUrl();
                this.incidentForm.photoFile = result.file;
                this.incidentForm.previewUrl = result.previewUrl;
                this.compressionInfo = `Siap unggah (${result.width}x${result.height}px • ${window.formatFileSize(result.originalSize)} → ${window.formatFileSize(result.compressedSize)})`;
            } catch (err) {
                this.errorMessage = err.message || 'Gagal memproses foto.';
            } finally {
                this.compressing = false;
            }
        },

        async submitOkStatus() {
            if (!this.canEdit || !this.selectedDay) return;

            this.saving = true;
            this.errorMessage = '';

            try {
                const res = await window.axios.post(config.storeUrl, {
                    department_id: this.departmentId,
                    record_date: this.selectedDay.date,
                    overall_status: 'ok',
                    notes: this.okForm.notes || '',
                });

                this.selectedDay.record = res.data.record;
                this.kpi = res.data.kpi;
                this.closeModal();
                window.showK3Toast(res.data.message, 'success');
            } catch (err) {
                this.errorMessage = this.extractError(err, 'Gagal menyimpan status OK.');
            } finally {
                this.saving = false;
            }
        },

        async submitIncident() {
            if (!this.canEdit || !this.selectedDay) return;

            if (this.isIncidentPhotoMissing()) {
                this.errorMessage = 'Foto bukti WAJIB dilampirkan untuk setiap kejadian.';
                return;
            }

            if (this.isK3CategoryMissing()) {
                this.errorMessage = 'Kategori kecelakaan K3 (tingkat keparahan) wajib dipilih untuk Isu K3.';
                return;
            }

            this.saving = true;
            this.errorMessage = '';

            try {
                const formData = new FormData();
                formData.append('category', this.incidentForm.category);
                formData.append('k3_category', this.incidentForm.category === 'k3_issue' ? (this.incidentForm.k3_category || '') : '');
                formData.append('incident_time', this.incidentForm.incident_time || '');
                formData.append('location', this.incidentForm.location || '');
                formData.append('notes', this.incidentForm.notes || '');

                if (this.incidentForm.photoFile) {
                    formData.append('photo', this.incidentForm.photoFile, this.incidentForm.photoFile.name);
                }

                let res;
                if (this.editingIncidentId) {
                    formData.append('_method', 'PUT');
                    res = await window.axios.post(`${config.incidentBaseUrl}/${this.editingIncidentId}`, formData, {
                        headers: { 'Content-Type': 'multipart/form-data' },
                    });
                } else {
                    formData.append('department_id', this.departmentId);
                    formData.append('record_date', this.selectedDay.date);
                    res = await window.axios.post(config.incidentStoreUrl, formData, {
                        headers: { 'Content-Type': 'multipart/form-data' },
                    });
                }

                this.selectedDay.record = res.data.record;
                this.kpi = res.data.kpi;
                this.cancelIncidentForm();
                window.showK3Toast(res.data.message, 'success');
            } catch (err) {
                this.errorMessage = this.extractError(err, 'Gagal menyimpan kejadian.');
            } finally {
                this.saving = false;
            }
        },

        async deleteIncident(inc) {
            if (!this.canEdit || !inc?.id) return;
            if (!confirm('Hapus kejadian ini? Status harian akan dihitung ulang secara otomatis.')) return;

            this.saving = true;
            this.errorMessage = '';

            try {
                const res = await window.axios.delete(`${config.incidentBaseUrl}/${inc.id}`);
                this.selectedDay.record = res.data.record;
                this.kpi = res.data.kpi;
                if (this.editingIncidentId === inc.id) {
                    this.cancelIncidentForm();
                }
                window.showK3Toast(res.data.message, 'info');
            } catch (err) {
                this.errorMessage = this.extractError(err, 'Gagal menghapus kejadian.');
            } finally {
                this.saving = false;
            }
        },

        async resetRecord() {
            if (!this.canEdit || !this.selectedDay?.record?.id) return;
            const incCount = this.currentIncidents().length;
            const msg = incCount > 0
                ? `Tanggal ini memiliki ${incCount} kejadian tercatat. Reset akan menghapus SEMUA kejadian dan fotonya. Lanjutkan?`
                : 'Apakah Anda yakin ingin mengosongkan (reset) status pada tanggal ini?';
            if (!confirm(msg)) return;

            this.saving = true;
            this.errorMessage = '';

            try {
                const res = await window.axios.delete(`${config.deleteUrlBase}/${this.selectedDay.record.id}`);
                this.selectedDay.record = null;
                this.kpi = res.data.kpi;
                this.closeModal();
                window.showK3Toast(res.data.message, 'info');
            } catch (err) {
                this.errorMessage = this.extractError(err, 'Gagal mereset catatan.');
            } finally {
                this.saving = false;
            }
        },

        extractError(err, fallback) {
            const errors = err.response?.data?.errors;
            if (errors) {
                const firstKey = Object.keys(errors)[0];
                return errors[firstKey][0];
            }
            return err.response?.data?.message || fallback;
        },
    };
}
</script>
@endpush
