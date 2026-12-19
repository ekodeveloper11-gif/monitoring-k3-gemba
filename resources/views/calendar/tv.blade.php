<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mode TV — Safety &amp; Environmental Cross Calendar | PT. Bevananda Mustika</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('theme');
                // Di Mode TV, jika belum pernah diset, default ke Dark Mode agar nyaman di monitor/TV pabrik
                if (saved === 'dark' || saved === null) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen lg:h-screen lg:overflow-hidden bg-slate-100 text-slate-900 antialiased transition-colors duration-200 dark:bg-slate-950 dark:text-slate-100">

<div x-data="tvKioskDashboard({
        initialPayload: @js($initialPayload),
        tvDataUrl: '{{ $tvDataUrl }}',
        exitUrl: '{{ $exitUrl }}'
    })"
    x-init="init()"
    @keydown.escape.window.prevent="goHome()"
    @keydown.window="handleKeydown($event)"
    @mousemove.window="handleMouseMove($event)"
    @touchstart.window="handleTouch($event)"
    class="relative flex min-h-screen lg:h-screen flex-col justify-between p-3 sm:p-4 lg:overflow-hidden">

    <!-- ======================================================================= -->
    <!-- HEADER TV RINGKAS & KONTRAS TINGGI                                      -->
    <!-- ======================================================================= -->
    <header class="flex flex-shrink-0 flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-2.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex items-center gap-3.5">
            <div class="flex h-11 sm:h-12 flex-shrink-0 items-center justify-center rounded-xl bg-white px-2.5 py-1 shadow-sm ring-1 ring-slate-200 dark:ring-white/20">
                <img src="{{ asset('images/logo-bevananda.webp') }}"
                     alt="Logo PT. Bevananda Mustika"
                     class="h-full w-auto object-contain">
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300">
                        <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        LIVE MONITORING • ALL DEPARTMENTS
                    </span>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        PT. BEVANANDA MUSTIKA
                    </span>
                </div>
                <h1 class="mt-0.5 text-lg sm:text-xl lg:text-2xl font-black tracking-tight text-slate-900 dark:text-white leading-tight">
                    Safety &amp; Environmental Cross Calendar —
                    <span class="text-beva-600 dark:text-emerald-400" x-text="`${calendar.month_name} ${calendar.year}`"></span>
                </h1>
            </div>
        </div>

        <!-- Jam Digital Real-Time + Status Auto-Refresh -->
        <div class="flex items-center gap-4">
            <div class="text-right">
                <div class="font-mono text-2xl sm:text-3xl font-black tracking-tight text-slate-900 dark:text-white leading-none" x-text="clockText"></div>
                <div class="mt-0.5 text-xs font-bold text-slate-500 dark:text-slate-400" x-text="today.date_label"></div>
            </div>
            <div class="hidden sm:flex flex-col items-end border-l border-slate-200 pl-3.5 text-[11px] dark:border-slate-700">
                <span class="inline-flex items-center gap-1.5 font-bold" :class="refreshing ? 'text-amber-500' : 'text-emerald-600 dark:text-emerald-400'">
                    <svg class="h-3.5 w-3.5" :class="refreshing ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span x-text="refreshing ? 'Memperbarui...' : `Auto-refresh ${countdown}d`"></span>
                </span>
                <span class="mt-0.5 font-semibold text-slate-400 dark:text-slate-500" x-text="`Update: ${updatedAt}`"></span>
            </div>
        </div>
    </header>

    <!-- ======================================================================= -->
    <!-- KONTEN UTAMA: KALENDER BESAR (KIRI 8 KOL) + PANEL KPI (KANAN 4 KOL)    -->
    <!-- ======================================================================= -->
    <main class="mt-3 grid min-h-0 flex-1 grid-cols-1 gap-3 lg:grid-cols-12">

        <!-- KIRI (8 KOLOM): KALENDER GABUNGAN ALL BERUKURAN BESAR -->
        <section class="flex min-h-0 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-3.5 sm:p-4 shadow-sm lg:col-span-8 dark:border-slate-800 dark:bg-slate-900">
            <div class="flex min-h-0 flex-1 flex-col">
                <!-- Header Hari -->
                <div class="grid flex-shrink-0 grid-cols-7 gap-2 border-b border-slate-100 pb-1.5 text-center dark:border-slate-800">
                    @foreach(['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'] as $idx => $dayHeader)
                        <div class="text-xs sm:text-sm lg:text-base font-black uppercase tracking-widest {{ $idx === 0 ? 'text-red-500 dark:text-red-400' : ($idx === 6 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-slate-400') }}">
                            {{ $dayHeader }}
                        </div>
                    @endforeach
                </div>

                <!-- Grid Bulatan Tanggal Besar (Auto-fit tinggi layar TV tanpa scroll) -->
                <div class="mt-2 grid flex-1 grid-cols-7 items-center gap-1.5 sm:gap-2">
                    <template x-for="blank in calendar.start_day_of_week" :key="'tv-blank-' + blank">
                        <div></div>
                    </template>

                    <template x-for="dayObj in calendar.days" :key="'tv-day-' + dayObj.date">
                        <div class="flex flex-col items-center justify-center">
                            <div class="relative flex h-12 w-12 sm:h-16 sm:w-16 xl:h-[72px] xl:w-[72px] 2xl:h-20 2xl:w-20 flex-col items-center justify-center rounded-full font-black shadow-md transition-all duration-300"
                                 :class="[
                                     tvCircleClass(dayObj),
                                     dayObj.is_today ? 'ring-4 ring-beva-500 ring-offset-2 ring-offset-white dark:ring-sky-400 dark:ring-offset-slate-900 scale-105' : ''
                                 ]">
                                <!-- Angka Tanggal -->
                                <span class="text-lg sm:text-2xl xl:text-3xl leading-none" x-text="dayObj.day"></span>

                                <!-- Progres Pelaporan x/7 -->
                                <span class="mt-0.5 text-[9px] sm:text-[11px] font-extrabold tracking-tight opacity-95"
                                      x-text="`${dayObj.reported_count ?? 0}/${dayObj.total_departments ?? 7}`"></span>

                                <!-- Badge Jumlah Kejadian -->
                                <span x-show="dayObj.record && dayObj.record.incidents_count > 0"
                                      x-cloak
                                      x-text="dayObj.record?.incidents_count"
                                      class="absolute -right-1 -top-1 flex h-5 min-w-[20px] sm:h-6 sm:min-w-[24px] items-center justify-center rounded-full bg-amber-400 px-1 text-[11px] font-black text-slate-950 shadow-lg ring-2 ring-white dark:ring-slate-900"></span>
                            </div>

                            <span x-show="dayObj.is_today"
                                  class="mt-0.5 rounded-full bg-beva-600 px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider text-white dark:bg-sky-500">
                                Hari Ini
                            </span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Legenda Warna -->
            <div class="mt-2 flex flex-shrink-0 flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-xs font-bold text-slate-600 dark:border-slate-800 dark:text-slate-300">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-emerald-500 shadow-xs"></span> OK / Aman</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-orange-500 shadow-xs"></span> Isu Lingkungan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-red-600 shadow-xs"></span> Isu K3</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3.5 w-3.5 rounded-full bg-slate-300 dark:bg-slate-700"></span> Belum Diisi</span>
                </div>
                <span class="text-xs font-semibold text-slate-400">
                    Kepatuhan Bulanan: <strong class="text-slate-700 dark:text-slate-200" x-text="`${calendar.kpi.compliance_rate ?? calendar.kpi.filled_pct}%`"></strong>
                </span>
            </div>
        </section>

        <!-- KANAN (4 KOLOM): PANEL KPI UTAMA (PADAT & FIT 1 LAYAR) -->
        <aside class="flex min-h-0 flex-col gap-2.5 lg:col-span-4">

            <!-- 1. HARI TANPA LTI / FATALITY -->
            <div class="relative flex-shrink-0 overflow-hidden rounded-2xl p-3.5 sm:p-4 shadow-lg transition-colors duration-300"
                 :class="ltiCardClass()">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-widest opacity-90">
                            Hari Tanpa LTI / Fatality (Work Accident)
                        </span>
                        <div class="mt-0.5 font-mono text-3xl sm:text-4xl font-black tracking-tight leading-none"
                             x-text="daysWithoutLti.display"></div>
                    </div>
                    <div x-show="daysWithoutLti.best_record_display"
                         x-cloak
                         class="rounded-xl px-2.5 py-1 text-right"
                         :class="daysWithoutLti.tone === 'amber' ? 'bg-slate-950/15 text-slate-950' : 'bg-white/15 text-white'">
                        <div class="text-[9px] font-bold uppercase tracking-wider opacity-85">Rekor</div>
                        <div class="text-xs sm:text-sm font-black leading-tight" x-text="daysWithoutLti.best_record_display"></div>
                    </div>
                </div>
                <div class="mt-1.5 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-xs font-bold opacity-95"
                             x-text="(daysWithoutLti.last_lti_date_formatted || daysWithoutLti.last_lti_date)
                                ? `LTI terakhir (Work Accident): ${daysWithoutLti.last_lti_date_formatted || daysWithoutLti.last_lti_date}`
                                : 'Belum ada tercatat Work Accident LTI/Fatality'"></div>
                        <div class="text-[10px] font-semibold opacity-80">
                            (Commuting Accident tidak dihitung)
                        </div>
                    </div>
                    <button type="button"
                            x-show="daysWithoutLti.last_lti_calendar_url"
                            x-cloak
                            @click="navigateToLastLti()"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-[11px] font-semibold transition"
                            :class="daysWithoutLti.tone === 'amber'
                                ? 'bg-slate-950/15 hover:bg-slate-950/25 text-slate-950'
                                : 'bg-white/20 hover:bg-white/30 text-white'"
                            title="Keluar fullscreen & lihat detail kejadian LTI terakhir di Kalender K3">
                        <span>Telusuri Kejadian</span>
                        <span aria-hidden="true">&#8599;</span>
                    </button>
                </div>
            </div>

            <!-- 2. SAFE MAN-HOURS -->
            <div class="relative flex-shrink-0 overflow-hidden rounded-2xl bg-gradient-to-br from-beva-700 via-beva-800 to-slate-900 p-3.5 text-white shadow-lg">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-widest text-sky-100">
                        Safe Man-Hours (Zero LTI)
                    </span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-white/15">
                        <svg class="h-4 w-4 text-sky-100" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                </div>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <div class="font-mono text-2xl sm:text-3xl font-black tracking-tight leading-none" x-text="safeManHours.formatted"></div>
                    <div class="text-[11px] font-semibold text-sky-100/90">
                        Jam Kerja Aman<span x-show="safeManHours.since" x-text="` • Sejak ${safeManHours.since}`"></span>
                    </div>
                </div>
            </div>

            <!-- 3. 3 KARTU KPI BULAN INI -->
            <div class="grid flex-shrink-0 grid-cols-3 gap-2.5">
                <div class="rounded-2xl border border-emerald-200 bg-white p-2.5 text-center shadow-sm dark:border-emerald-900/60 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Hari OK</div>
                    <div class="mt-0.5 text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 leading-none" x-text="calendar.kpi.ok"></div>
                    <div class="mt-0.5 text-[10px] font-bold text-slate-400" x-text="`${calendar.kpi.ok_pct}%`"></div>
                </div>
                <div class="rounded-2xl border border-orange-200 bg-white p-2.5 text-center shadow-sm dark:border-orange-900/60 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-orange-600 dark:text-orange-400">Isu Lingk.</div>
                    <div class="mt-0.5 text-2xl sm:text-3xl font-black text-orange-500 leading-none" x-text="calendar.kpi.env_issue"></div>
                    <div class="mt-0.5 text-[10px] font-bold text-slate-400">kejadian</div>
                </div>
                <div class="rounded-2xl border border-red-200 bg-white p-2.5 text-center shadow-sm dark:border-red-900/60 dark:bg-slate-900">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-red-600 dark:text-red-400">Isu K3</div>
                    <div class="mt-0.5 text-2xl sm:text-3xl font-black text-red-600 dark:text-red-400 leading-none" x-text="calendar.kpi.k3_issue"></div>
                    <div class="mt-0.5 text-[10px] font-bold text-slate-400">kejadian</div>
                </div>
            </div>

            <!-- 4. PROGRES PENGISIAN DEPARTEMEN HARI INI -->
            <div class="flex-shrink-0 rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Progres Pengisian Hari Ini
                        </div>
                        <div class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white leading-tight">
                            <span class="text-beva-600 dark:text-sky-400" x-text="today.reported"></span>
                            <span class="text-slate-400">/</span>
                            <span x-text="today.total"></span>
                            <span class="ml-1 text-xs font-bold text-slate-500 dark:text-slate-400">Departemen</span>
                        </div>
                    </div>
                    <div class="rounded-xl bg-slate-100 px-2.5 py-1 text-base font-black text-slate-800 dark:bg-slate-800 dark:text-white"
                         x-text="`${today.pct}%`"></div>
                </div>

                <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                    <div class="h-full rounded-full bg-gradient-to-r from-beva-500 to-emerald-500 transition-all duration-500"
                         :style="`width: ${today.pct}%`"></div>
                </div>

                <div class="mt-2 flex flex-wrap gap-1.5">
                    <template x-for="d in today.departments" :key="'tv-dept-' + d.code">
                        <span class="inline-flex items-center gap-1 rounded-lg px-2 py-0.5 text-[11px] font-extrabold transition"
                              :class="deptChipClass(d.status)"
                              :title="`${d.code} — ${d.name}`">
                            <span class="h-1.5 w-1.5 rounded-full" :class="deptDotClass(d.status)"></span>
                            <span x-text="d.code"></span>
                        </span>
                    </template>
                </div>
            </div>

            <!-- 5. TEMUAN TERBARU BULAN INI (RINGKAS & FIT SISA TINGGI) -->
            <div class="min-h-0 flex-1 overflow-hidden rounded-2xl border border-slate-200 bg-white p-3.5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Temuan Terbaru Bulan Ini
                    </span>
                    <span class="text-[11px] font-bold text-slate-400" x-text="`${recentIncidents.length} terbaru`"></span>
                </div>

                <template x-if="recentIncidents.length === 0">
                    <div class="mt-2 flex items-center justify-center gap-2.5 rounded-xl border border-dashed border-emerald-300 bg-emerald-50/50 py-3.5 px-3 text-center dark:border-emerald-900/60 dark:bg-emerald-950/20">
                        <span class="text-xl">🛡️</span>
                        <div class="text-left">
                            <div class="text-xs font-extrabold text-emerald-700 dark:text-emerald-400">Nihil Temuan K3 &amp; Lingkungan</div>
                            <div class="text-[11px] text-slate-500 dark:text-slate-400">Pertahankan budaya kerja aman (Zero Accident)!</div>
                        </div>
                    </div>
                </template>

                <div x-show="recentIncidents.length > 0" class="mt-2 space-y-1.5">
                    <template x-for="(inc, i) in recentIncidents.slice(0, 3)" :key="'tv-inc-' + i">
                        <div class="flex items-start gap-2 rounded-xl border p-2 text-[11px]"
                             :class="inc.category === 'k3_issue' ? 'border-red-200 bg-red-50/50 dark:border-red-900/60 dark:bg-red-950/30' : 'border-orange-200 bg-orange-50/50 dark:border-orange-900/60 dark:bg-orange-950/30'">
                            <span class="mt-0.5 flex-shrink-0 rounded-md px-1.5 py-0.5 text-[10px] font-black text-white"
                                  :class="inc.category === 'k3_issue' ? 'bg-red-600' : 'bg-orange-500'"
                                  x-text="inc.dept_code"></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-extrabold text-slate-900 dark:text-white" x-text="inc.category_label"></span>
                                    <span class="flex-shrink-0 text-[10px] font-bold text-slate-500 dark:text-slate-400" x-text="inc.date"></span>
                                </div>
                                <div class="truncate text-slate-600 dark:text-slate-300" x-text="inc.notes"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </aside>
    </main>

    <!-- ======================================================================= -->
    <!-- TOMBOL KONTROL MELAYANG: AUTO-HIDE, MUNCUL SAAT KURSOR KE BAWAH LAYAR   -->
    <!-- ======================================================================= -->
    <div @mouseenter="controlsHovered = true; controlsActive = true"
         @mouseleave="controlsHovered = false; scheduleHideControls()"
         class="fixed bottom-4 left-1/2 z-50 flex -translate-x-1/2 items-center gap-2 rounded-2xl border border-slate-300/90 bg-white/95 p-1.5 shadow-2xl backdrop-blur transition-all duration-300 dark:border-slate-700 dark:bg-slate-900/95"
         :class="controlsActive ? 'opacity-100 translate-y-0 pointer-events-auto' : 'opacity-0 translate-y-4 pointer-events-none'">
        <!-- Toggle Fullscreen -->
        <button type="button"
                @click="toggleFullscreen()"
                class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                title="Aktifkan / Keluar Layar Penuh">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
            </svg>
            <span class="hidden sm:inline" x-text="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"></span>
        </button>

        <!-- Manual Refresh -->
        <button type="button"
                @click="fetchLatest()"
                :disabled="refreshing"
                class="inline-flex items-center gap-1 rounded-xl px-2.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-100 disabled:opacity-50 dark:text-slate-200 dark:hover:bg-slate-800"
                title="Refresh Data Sekarang">
            <svg class="h-4 w-4" :class="refreshing ? 'animate-spin' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
        </button>

        <!-- Toggle Light / Dark Mode -->
        <button type="button"
                @click="toggleTheme()"
                class="inline-flex items-center justify-center rounded-xl p-2 text-slate-700 hover:bg-slate-100 dark:text-amber-300 dark:hover:bg-slate-800"
                title="Ganti Light / Dark Mode">
            <svg x-show="isDark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            <svg x-show="!isDark" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
        </button>

        <!-- Tombol Home / Kembali ke Data -->
        <button type="button"
                @click="goHome()"
                class="inline-flex items-center gap-1.5 rounded-xl bg-beva-600 px-3.5 py-2 text-xs font-extrabold text-white shadow-sm transition hover:bg-beva-700 dark:bg-sky-500 dark:text-slate-950 dark:hover:bg-sky-400"
                title="Kembali ke Data Utama (Pintasan: Esc atau H)">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <span>Home</span>
        </button>
    </div>
</div>

<script>
function tvKioskDashboard(config) {
    let controlsTimer = null;

    return {
        calendar: config.initialPayload.calendar,
        daysWithoutLti: config.initialPayload.days_without_lti,
        safeManHours: config.initialPayload.safe_man_hours,
        today: config.initialPayload.today,
        recentIncidents: config.initialPayload.recent_incidents || [],
        updatedAt: config.initialPayload.updated_at,
        tvDataUrl: config.tvDataUrl,
        exitUrl: config.exitUrl,

        clockText: '',
        countdown: 60,
        refreshing: false,
        isFullscreen: false,
        controlsActive: false,
        controlsHovered: false,
        isDark: document.documentElement.classList.contains('dark'),

        init() {
            this.updateClock();
            setInterval(() => {
                this.updateClock();
                if (!this.refreshing) {
                    this.countdown--;
                    if (this.countdown <= 0) {
                        this.fetchLatest();
                    }
                }
            }, 1000);

            document.addEventListener('fullscreenchange', () => {
                this.isFullscreen = !!document.fullscreenElement;
            });
        },

        handleMouseMove(event) {
            const nearBottom = event.clientY >= (window.innerHeight - 96);
            if (nearBottom) {
                this.controlsActive = true;
                if (controlsTimer) clearTimeout(controlsTimer);
            } else if (!this.controlsHovered) {
                this.scheduleHideControls();
            }
        },

        handleTouch(event) {
            const touch = event.touches && event.touches[0];
            if (!touch || touch.clientY >= (window.innerHeight - 140)) {
                this.controlsActive = true;
                if (controlsTimer) clearTimeout(controlsTimer);
                controlsTimer = setTimeout(() => {
                    if (!this.controlsHovered) this.controlsActive = false;
                }, 4000);
            }
        },

        scheduleHideControls() {
            if (controlsTimer) clearTimeout(controlsTimer);
            controlsTimer = setTimeout(() => {
                if (!this.controlsHovered) {
                    this.controlsActive = false;
                }
            }, 1000);
        },

        updateClock() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            this.clockText = `${hh}:${mm}:${ss}`;
        },

        async fetchLatest() {
            if (this.refreshing) return;
            this.refreshing = true;
            try {
                const res = await fetch(this.tvDataUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    const data = await res.json();
                    this.calendar = data.calendar;
                    if (data.days_without_lti) {
                        this.daysWithoutLti = data.days_without_lti;
                    }
                    this.safeManHours = data.safe_man_hours;
                    this.today = data.today;
                    this.recentIncidents = data.recent_incidents || [];
                    this.updatedAt = data.updated_at;
                }
            } catch (e) {
                console.error('Auto-refresh TV gagal:', e);
            } finally {
                this.countdown = 60;
                this.refreshing = false;
            }
        },

        async toggleFullscreen() {
            try {
                if (!document.fullscreenElement) {
                    await document.documentElement.requestFullscreen();
                } else {
                    await document.exitFullscreen();
                }
            } catch (e) {
                console.warn('Fullscreen tidak didukung:', e);
            }
        },

        toggleTheme() {
            this.isDark = !this.isDark;
            document.documentElement.classList.toggle('dark', this.isDark);
            try {
                localStorage.setItem('theme', this.isDark ? 'dark' : 'light');
            } catch (e) {}
        },

        handleKeydown(event) {
            if (event.ctrlKey || event.altKey || event.metaKey) return;
            const key = (event.key || '').toLowerCase();
            if (key === 'h') {
                event.preventDefault();
                this.goHome();
            }
        },

        async goHome() {
            try {
                if (document.fullscreenElement && document.exitFullscreen) {
                    await document.exitFullscreen();
                }
            } catch (e) {
                // Abaikan jika fullscreen sudah keluar
            }
            window.location.href = this.exitUrl;
        },

        async navigateToLastLti() {
            const targetUrl = this.daysWithoutLti?.last_lti_calendar_url;
            if (!targetUrl) return;
            try {
                if (document.fullscreenElement && document.exitFullscreen) {
                    await document.exitFullscreen();
                }
            } catch (e) {
                // Abaikan jika fullscreen sudah keluar
            }
            window.location.href = targetUrl;
        },

        ltiCardClass() {
            const tone = this.daysWithoutLti?.tone || 'emerald';
            if (tone === 'red') {
                return 'bg-gradient-to-br from-red-600 via-red-600 to-rose-700 text-white';
            }
            if (tone === 'amber') {
                return 'bg-gradient-to-br from-amber-400 via-amber-500 to-orange-500 text-slate-950';
            }
            return 'bg-gradient-to-br from-emerald-600 via-emerald-700 to-teal-800 text-white';
        },

        tvCircleClass(dayObj) {
            if (!dayObj.record) {
                return 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
            }
            const status = dayObj.record.overall_status || dayObj.record.status;
            switch (status) {
                case 'ok':
                    return 'bg-emerald-500 text-white shadow-emerald-500/30';
                case 'env_issue':
                    return 'bg-orange-500 text-white shadow-orange-500/30';
                case 'k3_issue':
                    return 'bg-red-600 text-white shadow-red-600/40';
                default:
                    return 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400';
            }
        },

        deptChipClass(status) {
            switch (status) {
                case 'ok':
                    return 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300';
                case 'env_issue':
                    return 'bg-orange-100 text-orange-800 dark:bg-orange-900/50 dark:text-orange-300';
                case 'k3_issue':
                    return 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300';
                default:
                    return 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
            }
        },

        deptDotClass(status) {
            switch (status) {
                case 'ok': return 'bg-emerald-500';
                case 'env_issue': return 'bg-orange-500';
                case 'k3_issue': return 'bg-red-600';
                default: return 'bg-slate-400 dark:bg-slate-600';
            }
        },
    };
}
</script>
</body>
</html>
