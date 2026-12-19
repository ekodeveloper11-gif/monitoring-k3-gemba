@extends('layouts.app')

@section('title', 'Grafik & Statistik K3 / Lingkungan')

@push('styles')
<style>
    @media print {
        header, footer, .no-print {
            display: none !important;
        }
        body {
            background: #ffffff !important;
            color: #0f172a !important;
        }
        .card-k3 {
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>
@endpush

@section('content')
@php
    $authUser = auth()->user();
    $currentYear = now()->year;
@endphp

<div x-data="k3AnalyticsApp({
        initialData: @js($analyticsData),
        dataUrl: '{{ route('analytics.data') }}',
        pageUrl: '{{ route('analytics.index') }}',
        calendarUrl: '{{ route('calendar.index') }}'
    })"
    x-init="init()"
    class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    ISO 45001 &amp; 14001
                </span>
                <span class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200"
                      x-text="meta.department_label"></span>
                <span class="inline-flex items-center rounded-md bg-slate-200/80 px-2 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                      x-text="meta.period_label"></span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Dashboard Analytics &amp; Grafik K3 / Lingkungan
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Ringkasan KPI, tren bulanan, jumlah kejadian nyata (multi-kejadian), dan kepatuhan pengisian lintas departemen PT. Bevananda Mustika.
            </p>
        </div>

        <div class="no-print flex flex-wrap items-center gap-2">
            <button type="button"
                    @click="window.print()"
                    class="btn-secondary text-xs sm:text-sm">
                <svg class="h-4 w-4 text-slate-600 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak Laporan
            </button>
            <a href="{{ route('calendar.index') }}" class="btn-primary text-xs sm:text-sm">
                Buka Kalender K3
            </a>
        </div>
    </div>

    <!-- PIC Quick Focus Banner -->
    @if($authUser->isPic() && $authUser->department)
        <div class="no-print flex flex-col gap-3 rounded-2xl border border-beva-200 bg-beva-50/70 px-4 py-3 text-sm text-beva-900 sm:flex-row sm:items-center sm:justify-between dark:border-beva-800 dark:bg-beva-950/40 dark:text-beva-100">
            <div class="flex items-center gap-2.5">
                <svg class="h-5 w-5 flex-shrink-0 text-beva-600 dark:text-beva-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>
                    Anda login sebagai <strong>PIC {{ $authUser->department->display_name }}</strong>. Anda dapat memfokuskan grafik pada departemen Anda atau melihat agregat seluruh perusahaan.
                </span>
            </div>
            <div class="flex items-center gap-2 whitespace-nowrap">
                <button type="button"
                        @click="setDepartmentAndFetch('{{ $authUser->department_id }}')"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                        :class="filters.department_id === '{{ $authUser->department_id }}' ? 'bg-beva-600 text-white' : 'bg-white text-beva-700 border border-beva-200 hover:bg-beva-100 dark:bg-slate-800 dark:text-beva-200 dark:border-slate-700'">
                    Fokus {{ $authUser->department->code }}
                </button>
                <button type="button"
                        @click="setDepartmentAndFetch('')"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                        :class="filters.department_id === '' ? 'bg-beva-600 text-white' : 'bg-white text-beva-700 border border-beva-200 hover:bg-beva-100 dark:bg-slate-800 dark:text-beva-200 dark:border-slate-700'">
                    Semua Departemen
                </button>
            </div>
        </div>
    @endif

    <!-- Global Filter Bar -->
    <div class="no-print card-k3 p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-2">
                <label for="analytics_year" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tahun</label>
                <select id="analytics_year" x-model="filters.year" @change="fetchAnalytics()" class="form-input-k3 mt-1 font-medium">
                    @foreach($years as $yOpt)
                        <option value="{{ $yOpt }}">{{ $yOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="analytics_month" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Bulan</label>
                <select id="analytics_month" x-model="filters.month" @change="fetchAnalytics()" class="form-input-k3 mt-1 font-medium">
                    <option value="">Semua Bulan (Tahunan)</option>
                    @foreach($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}">{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-5">
                <label for="analytics_department" class="block text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Departemen</label>
                <select id="analytics_department" x-model="filters.department_id" @change="fetchAnalytics()" class="form-input-k3 mt-1 font-medium">
                    <option value="">Semua Departemen ({{ $departments->count() }} Departemen Aktif)</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">
                            {{ $dept->code }} — {{ $dept->name }}
                            @if($authUser->isPic() && $authUser->department_id === $dept->id)
                                (Dept. Anda)
                            @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center justify-end gap-2 lg:col-span-2">
                <button type="button"
                        @click="resetFilters({{ $currentYear }})"
                        :disabled="loading"
                        class="btn-secondary w-full text-xs sm:text-sm">
                    <span x-show="!loading">Reset Filter</span>
                    <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5">
                        <svg class="h-4 w-4 animate-spin text-beva-600 dark:text-beva-400" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        Memuat...
                    </span>
                </button>
            </div>
        </div>

        <template x-if="errorMessage">
            <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300" x-text="errorMessage"></div>
        </template>
    </div>

    <!-- 4 Kartu Ringkasan KPI -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4" :class="loading && 'opacity-70 transition-opacity'">
        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-emerald-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Hari OK (Hijau)</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 dark:bg-emerald-900/50 dark:text-emerald-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400" x-text="kpi.ok.toLocaleString('id-ID')"></span>
                <span class="text-xs font-semibold text-slate-400">hari aman</span>
            </div>
            <div class="mt-1.5 flex items-center justify-between text-xs">
                <span class="font-bold text-emerald-700 dark:text-emerald-400" x-text="`${kpi.ok_pct}% dari periode`"></span>
                <span class="text-slate-400" x-text="`/ ${kpi.total_expected_days.toLocaleString('id-ID')} slot`"></span>
            </div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-orange-500"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Isu Lingkungan (Oranye)</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-orange-100 text-orange-600 dark:bg-orange-900/50 dark:text-orange-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-orange-600 dark:text-orange-400" x-text="kpi.env_issue.toLocaleString('id-ID')"></span>
                <span class="text-xs font-semibold text-slate-400">kejadian</span>
            </div>
            <div class="mt-1.5 flex items-center justify-between text-xs">
                <span class="font-bold text-orange-700 dark:text-orange-400" x-text="`${kpi.env_issue_pct}% proporsi`"></span>
                <a href="{{ route('findings.index', ['status' => 'env_issue']) }}" class="no-print font-semibold text-orange-600 hover:underline dark:text-orange-400">Lihat Log &rarr;</a>
            </div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-red-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Isu K3 (Merah)</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-red-100 text-red-600 dark:bg-red-900/50 dark:text-red-400">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-red-600 dark:text-red-400" x-text="kpi.k3_issue.toLocaleString('id-ID')"></span>
                <span class="text-xs font-semibold text-slate-400">kejadian</span>
            </div>
            <div class="mt-1.5 flex items-center justify-between text-xs">
                <span class="font-bold text-red-700 dark:text-red-400" x-text="`${kpi.k3_issue_pct}% proporsi`"></span>
                <a href="{{ route('findings.index', ['status' => 'k3_issue']) }}" class="no-print font-semibold text-red-600 hover:underline dark:text-red-400">Lihat Log &rarr;</a>
            </div>
        </div>

        <div class="card-k3 relative overflow-hidden p-4 sm:p-5">
            <div class="absolute right-0 top-0 h-full w-1.5 bg-beva-600"></div>
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kepatuhan Pengisian</span>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-beva-100 text-beva-600 dark:bg-beva-900/50 dark:text-beva-200">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
            </div>
            <div class="mt-2.5 flex items-baseline gap-2">
                <span class="text-3xl font-extrabold text-beva-700 dark:text-beva-200" x-text="`${kpi.completion_rate}%`"></span>
                <span class="text-xs font-semibold text-slate-400">terisi</span>
            </div>
            <div class="mt-2">
                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                    <div class="h-full rounded-full transition-all duration-500"
                         :class="complianceBarClass(kpi.completion_rate)"
                         :style="`width: ${Math.min(100, kpi.completion_rate)}%`"></div>
                </div>
                <div class="mt-1 text-[11px] font-medium text-slate-500 dark:text-slate-400"
                     x-text="`${kpi.filled.toLocaleString('id-ID')} / ${kpi.total_expected_days.toLocaleString('id-ID')} hari-dept terisi`"></div>
            </div>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- INDIKATOR KINERJA K3 (LAGGING & LEADING INDICATORS — ISO 45001)         -->
    <!-- ======================================================================= -->
    <div class="space-y-4" :class="loading && 'opacity-70 transition-opacity'">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Indikator Kinerja K3 (Lagging &amp; Leading Indicators)
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Dihitung otomatis dari <strong>Laporan Kecelakaan Kerja (BM-F-WM-12 R02)</strong> dan <strong>Monthly Man-Hours</strong> (basis 1.000.000 jam kerja).
                </p>
            </div>
            <div class="no-print flex flex-wrap items-center gap-2">
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                      x-text="`Total Man-Hours: ${Number(k3Metrics.total_man_hours || 0).toLocaleString('id-ID')} jam`"></span>
                @if($authUser->canManageManHours())
                    <a href="{{ route('man-hours.index') }}" class="btn-secondary text-xs">
                        Input Man-Hours &rarr;
                    </a>
                @endif
            </div>
        </div>

        <template x-if="!k3Metrics.has_man_hours">
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-800 dark:border-amber-800/70 dark:bg-amber-950/30 dark:text-amber-200">
                Data <strong>Man-Hours</strong> untuk periode/departemen ini belum diisi (`0 jam`), sehingga nilai LTIFR, SR, dan TRIFR ditampilkan <code>-</code>.
                @if($authUser->canManageManHours())
                    <a href="{{ route('man-hours.index') }}" class="ml-1 font-bold underline">Isi sekarang &rarr;</a>
                @endif
            </div>
        </template>

        <!-- 6 Kartu KPI K3 -->
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            <!-- 1. LTIFR -->
            <div class="card-k3 border-t-4 border-t-red-600 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">LTIFR</div>
                <div class="mt-1.5 text-2xl font-extrabold text-red-600 dark:text-red-400" x-text="k3Metrics.ltifr_display"></div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400" x-text="`LTI: ${k3Metrics.counts.lti} kasus`"></div>
            </div>

            <!-- 2. SR (Severity Rate / LTISR) -->
            <div class="card-k3 border-t-4 border-t-rose-500 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">SR (LTISR)</div>
                <div class="mt-1.5 text-2xl font-extrabold text-rose-600 dark:text-rose-400" x-text="k3Metrics.sr_display"></div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400" x-text="`Hari hilang: ${k3Metrics.lost_days_lti} hr`"></div>
            </div>

            <!-- 3. TRIFR -->
            <div class="card-k3 border-t-4 border-t-orange-500 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">TRIFR</div>
                <div class="mt-1.5 text-2xl font-extrabold text-orange-600 dark:text-orange-400" x-text="k3Metrics.trifr_display"></div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"
                     x-text="`Fat/LTI/MTC: ${k3Metrics.counts.fatality + k3Metrics.counts.lti + k3Metrics.counts.mtc}`"></div>
            </div>

            <!-- 4. IR (%) -->
            <div class="card-k3 border-t-4 border-t-amber-500 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">IR (%)</div>
                <div class="mt-1.5 text-2xl font-extrabold text-amber-600 dark:text-amber-400" x-text="k3Metrics.ir_display"></div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400" x-text="`Karyawan: ${k3Metrics.avg_employees} org`"></div>
            </div>

            <!-- 5. Safe Man-Hours -->
            <div class="card-k3 border-t-4 border-t-emerald-500 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Safe Man-Hours</div>
                <div class="mt-1.5 truncate text-2xl font-extrabold text-emerald-600 dark:text-emerald-400" x-text="k3Metrics.safe_man_hours_display"></div>
                <div class="mt-1 truncate text-[11px] text-slate-500 dark:text-slate-400"
                     x-text="k3Metrics.last_lti_date ? `Sejak ${k3Metrics.last_lti_date}` : 'Nihil LTI / Fatality'"></div>
            </div>

            <!-- 6. Nearmiss Ratio -->
            <div class="card-k3 border-t-4 border-t-beva-600 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Nearmiss Ratio</div>
                <div class="mt-1.5 text-2xl font-extrabold text-beva-700 dark:text-beva-300" x-text="k3Metrics.nearmiss_ratio_display"></div>
                <div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"
                     x-text="`NM: ${k3Metrics.counts.nearmiss} | Cedera: ${k3Metrics.nearmiss_denominator}`"></div>
            </div>
        </div>

        <!-- Line Chart: Tren LTIFR & TRIFR 12 Bulan -->
        <div class="card-k3 flex flex-col p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tren LTIFR &amp; TRIFR 12 Bulan (Jan–Des)</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="`Tahun ${filters.year} — ${meta.department_label} (per 1.000.000 jam kerja)`"></p>
                </div>
                <button type="button"
                        @click="downloadChart('ltifrTrifr', 'tren-ltifr-trifr')"
                        class="no-print inline-flex flex-shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        title="Download Grafik sebagai PNG untuk slide RTM">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    PNG
                </button>
            </div>

            <div class="relative mt-4 h-72 w-full">
                <canvas x-ref="ltifrTrifrCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- ANALISIS GRAFIK LAPORAN KECELAKAAN KERJA (5 GRAFIK DETAIL)              -->
    <!-- ======================================================================= -->
    <div class="space-y-4" :class="loading && 'opacity-70 transition-opacity'">
        <div>
            <h2 class="text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">
                Analisis Laporan Kecelakaan Kerja (BM-F-WM-12 R02)
            </h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Breakdown kecelakaan berdasarkan klasifikasi, kategori keparahan, departemen, bulan, serta status kepegawaian.
            </p>
        </div>

        <!-- Baris A: Klasifikasi Kecelakaan + Kategori Kecelakaan -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <!-- 1. Klasifikasi Kecelakaan -->
            <div class="card-k3 flex flex-col p-5 lg:col-span-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Klasifikasi Kecelakaan</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Workplace Incident vs Commuting Accident</p>
                    </div>
                    <button type="button"
                            @click="downloadChart('accClassification', 'klasifikasi-kecelakaan')"
                            class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        PNG
                    </button>
                </div>
                <div class="relative mt-4 h-64 w-full">
                    <canvas x-ref="accClassificationCanvas"></canvas>
                </div>
            </div>

            <!-- 2. Kategori Kecelakaan -->
            <div class="card-k3 flex flex-col p-5 lg:col-span-7">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Kategori Kecelakaan</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Fatality, LTI, MTC, FAC, Nearmiss, &amp; Property Damage</p>
                    </div>
                    <button type="button"
                            @click="downloadChart('accCategory', 'kategori-kecelakaan')"
                            class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        PNG
                    </button>
                </div>
                <div class="relative mt-4 h-64 w-full">
                    <canvas x-ref="accCategoryCanvas"></canvas>
                </div>
            </div>
        </div>

        <!-- Baris B: Kecelakaan per Departemen + Kecelakaan per Bulan -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- 3. Kecelakaan per Departemen -->
            <div class="card-k3 flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Kecelakaan per Departemen</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Diurutkan dari jumlah kecelakaan terbanyak di posisi atas</p>
                    </div>
                    <button type="button"
                            @click="downloadChart('accByDept', 'kecelakaan-per-departemen')"
                            class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        PNG
                    </button>
                </div>
                <div class="relative mt-4 w-full" :style="`height: ${accDeptChartHeight}`">
                    <canvas x-ref="accByDeptCanvas"></canvas>
                </div>
            </div>

            <!-- 4. Kecelakaan per Bulan -->
            <div class="card-k3 flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Kecelakaan per Bulan (Jan–Des)</h3>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="`Tahun ${filters.year} — ${meta.department_label}`"></p>
                    </div>
                    <button type="button"
                            @click="downloadChart('accByMonth', 'kecelakaan-per-bulan')"
                            class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                        PNG
                    </button>
                </div>
                <div class="relative mt-4 h-72 w-full flex-1">
                    <canvas x-ref="accByMonthCanvas"></canvas>
                </div>
            </div>
        </div>

        <!-- Baris C: Kategori Kecelakaan / Status Kepegawaian -->
        <div class="card-k3 flex flex-col p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Kategori Kecelakaan / Status Kepegawaian</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Perbandingan kategori kecelakaan berdasarkan status kepegawaian (Tetap, Kontrak, Outsourcing, Magang/Harian)</p>
                </div>
                <button type="button"
                        @click="downloadChart('accByEmployment', 'kategori-kecelakaan-status-kepegawaian')"
                        class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    PNG
                </button>
            </div>
            <div class="relative mt-4 h-72 w-full">
                <canvas x-ref="accByEmploymentCanvas"></canvas>
            </div>
        </div>
        <!-- Baris D: Tren Kecelakaan Kerja Tahun ke Tahun (Year-over-Year) -->
        <div class="card-k3 flex flex-col p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900 dark:text-white">Tren Kecelakaan Kerja Tahun ke Tahun (Year-over-Year)</h3>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Perbandingan jumlah kecelakaan kerja antar tahun (Work Accident, Commuting Accident, &amp; garis tren total)</p>
                </div>
                <button type="button"
                        @click="downloadChart('accByYear', 'tren-kecelakaan-tahun-ke-tahun')"
                        class="no-print inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    PNG
                </button>
            </div>
            <div class="relative mt-4 h-72 w-full">
                <canvas x-ref="accByYearCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- Row 1 Charts: Donut Distribusi Status + Tren 12 Bulan -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12" :class="loading && 'opacity-70 transition-opacity'">
        <div class="card-k3 flex flex-col p-5 lg:col-span-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Distribusi Status K3 &amp; Lingkungan</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="`Proporsi status & kejadian periode ${meta.period_label}`"></p>
                </div>
                <button type="button"
                        @click="downloadChart('donut', 'distribusi-status-k3')"
                        class="no-print inline-flex flex-shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        title="Download Grafik sebagai PNG untuk slide RTM">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    PNG
                </button>
            </div>

            <div class="relative mt-4 h-72 w-full">
                <canvas x-ref="donutCanvas"></canvas>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-xs dark:border-slate-800">
                <div class="flex items-center justify-between rounded-lg bg-emerald-50/70 px-2.5 py-1.5 dark:bg-emerald-950/40">
                    <span class="font-semibold text-emerald-800 dark:text-emerald-300">Hari OK</span>
                    <span class="font-extrabold text-emerald-700 dark:text-emerald-400" x-text="`${kpi.ok} (${donut.percentages[0]}%)`"></span>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-orange-50/70 px-2.5 py-1.5 dark:bg-orange-950/40">
                    <span class="font-semibold text-orange-800 dark:text-orange-300">Lingkungan</span>
                    <span class="font-extrabold text-orange-700 dark:text-orange-400" x-text="`${kpi.env_issue} (${donut.percentages[1]}%)`"></span>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-red-50/70 px-2.5 py-1.5 dark:bg-red-950/40">
                    <span class="font-semibold text-red-800 dark:text-red-300">Isu K3</span>
                    <span class="font-extrabold text-red-700 dark:text-red-400" x-text="`${kpi.k3_issue} (${donut.percentages[2]}%)`"></span>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-slate-100 px-2.5 py-1.5 dark:bg-slate-800">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">Belum Diisi</span>
                    <span class="font-extrabold text-slate-700 dark:text-slate-200" x-text="`${kpi.empty} (${donut.percentages[3]}%)`"></span>
                </div>
            </div>
        </div>

        <div class="card-k3 flex flex-col p-5 lg:col-span-7">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Tren K3 &amp; Lingkungan 12 Bulan (Jan–Des)</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400" x-text="`Tahun ${filters.year} — ${meta.department_label} (dihitung per kejadian nyata)`"></p>
                </div>
                <div class="no-print flex flex-wrap items-center gap-2">
                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-semibold dark:border-slate-700 dark:bg-slate-800">
                        <button type="button"
                                @click="setTrendType('bar')"
                                class="rounded-md px-2.5 py-1 transition"
                                :class="trendType === 'bar' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-white'">
                            Stacked Bar
                        </button>
                        <button type="button"
                                @click="setTrendType('line')"
                                class="rounded-md px-2.5 py-1 transition"
                                :class="trendType === 'line' ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-white'">
                            Line
                        </button>
                    </div>
                    <button type="button"
                            @click="downloadChart('trend', 'tren-k3-12-bulan')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                            title="Download Grafik sebagai PNG untuk slide RTM">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        PNG
                    </button>
                </div>
            </div>

            <div class="relative mt-4 h-80 w-full flex-1">
                <canvas x-ref="trendCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- Row 2 Charts: Perbandingan Isu per Departemen + Kepatuhan Pengisian per Departemen -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2" :class="loading && 'opacity-70 transition-opacity'">
        <div class="card-k3 flex flex-col p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Perbandingan Kejadian per Departemen</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Diurutkan berdasarkan jumlah kejadian <strong class="dark:text-slate-200">Merah + Oranye terbanyak</strong> di posisi teratas.
                    </p>
                </div>
                <div class="no-print flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="toggleOkInDeptChart()"
                            class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition"
                            :class="includeOkInDeptChart ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'">
                        <span class="h-2 w-2 rounded-full" :class="includeOkInDeptChart ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                        Sertakan OK
                    </button>
                    <button type="button"
                            @click="downloadChart('deptIssues', 'perbandingan-isu-departemen')"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                            title="Download Grafik sebagai PNG untuk slide RTM">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        PNG
                    </button>
                </div>
            </div>

            <div class="relative mt-4 w-full" :style="`height: ${deptChartHeight}`">
                <canvas x-ref="deptIssuesCanvas"></canvas>
            </div>
        </div>

        <div class="card-k3 flex flex-col p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Tingkat Kepatuhan Pengisian per Departemen</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                        Persentase <code class="dark:text-slate-300">(Hari Terisi / Total Hari Periode) × 100%</code> per departemen.
                    </p>
                </div>
                <button type="button"
                        @click="downloadChart('deptCompliance', 'kepatuhan-pengisian-departemen')"
                        class="no-print inline-flex flex-shrink-0 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                        title="Download Grafik sebagai PNG untuk slide RTM">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    PNG
                </button>
            </div>

            <div class="relative mt-4 w-full" :style="`height: ${complianceChartHeight}`">
                <canvas x-ref="deptComplianceCanvas"></canvas>
            </div>
        </div>
    </div>

    <!-- Detail Tabel & Progress Bar Kepatuhan per Departemen -->
    <div class="card-k3 overflow-hidden" :class="loading && 'opacity-70 transition-opacity'">
        <div class="flex flex-col gap-1 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Rincian Kepatuhan &amp; Kejadian per Departemen</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400" x-text="`Periode ${meta.period_label} — Diurutkan berdasarkan prioritas kejadian (Merah + Oranye terbanyak)`"></p>
            </div>
            <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> &ge;80% Baik</span>
                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> 50–79% Perlu Pantau</span>
                <span class="inline-flex items-center gap-1"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span> &lt;50% Rendah</span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3">Departemen</th>
                        <th class="px-3 py-3 text-center">Hari OK</th>
                        <th class="px-3 py-3 text-center">Kej. Lingkungan</th>
                        <th class="px-3 py-3 text-center">Kej. K3</th>
                        <th class="px-3 py-3 text-center">Total Kejadian</th>
                        <th class="px-4 py-3 min-w-[210px]">Kepatuhan Pengisian</th>
                        <th class="no-print px-4 py-3 text-right">Kalender</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    <template x-for="dept in departmentIssues" :key="dept.id">
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-slate-800 dark:bg-slate-800 dark:text-slate-200" x-text="dept.code"></span>
                                    <span class="text-xs font-semibold text-slate-700 sm:text-sm dark:text-slate-200" x-text="dept.name"></span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-center">
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300" x-text="dept.ok"></span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold"
                                      :class="dept.env_issue > 0 ? 'bg-orange-100 text-orange-700 dark:bg-orange-900/50 dark:text-orange-300' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500'"
                                      x-text="dept.env_issue"></span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold"
                                      :class="dept.k3_issue > 0 ? 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300' : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500'"
                                      x-text="dept.k3_issue"></span>
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-center">
                                <span class="text-xs font-extrabold"
                                      :class="dept.total_issues > 0 ? 'text-red-700 dark:text-red-400' : 'text-slate-400 dark:text-slate-500'"
                                      x-text="dept.total_issues"></span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        <div class="h-full rounded-full transition-all duration-500"
                                             :class="complianceBarClass(dept.completion_rate)"
                                             :style="`width: ${Math.min(100, dept.completion_rate)}%`"></div>
                                    </div>
                                    <span class="inline-flex min-w-[54px] justify-center rounded-full px-2 py-0.5 text-xs font-bold"
                                          :class="complianceBadgeClass(dept.completion_rate)"
                                          x-text="`${dept.completion_rate}%`"></span>
                                </div>
                                <div class="mt-0.5 text-[11px] text-slate-400"
                                     x-text="`${dept.filled} dari ${dept.total_days} hari terisi`"></div>
                            </td>
                            <td class="no-print whitespace-nowrap px-4 py-3 text-right">
                                <a :href="departmentCalendarHref(dept.id)"
                                   class="inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-beva-700 transition hover:bg-beva-50 dark:border-slate-700 dark:bg-slate-800 dark:text-beva-200 dark:hover:bg-slate-700">
                                    Lihat &rarr;
                                </a>
                            </td>
                        </tr>
                    </template>
                    <template x-if="departmentIssues.length === 0">
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                Tidak ada departemen aktif ditemukan.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
