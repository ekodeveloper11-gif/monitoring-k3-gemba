<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kalender K3 & Lingkungan') — PT. Bevananda Mustika</title>

    <!-- Anti-Flicker Theme Script: terapkan dark class sebelum render -->
    <script>
        if (localStorage.getItem('theme') === 'dark' ||
            (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media screen {
            main .overflow-x-auto:has(> table),
            main .overflow-auto:has(> table) {
                max-height: 70vh;
                overflow: auto;
            }
            main table > thead {
                position: sticky;
                top: 0;
                z-index: 15;
            }
            main table > thead th {
                background-color: #f8fafc;
                box-shadow: inset 0 -1px 0 #e2e8f0;
            }
            html.dark main table > thead th {
                background-color: #1e293b;
                box-shadow: inset 0 -1px 0 #334155;
            }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-800 dark:bg-slate-950 dark:text-slate-100">
    @guest
        <!-- Floating Theme Toggle for Guest (Login Page) -->
        <div class="fixed right-4 top-4 z-40" x-data="themeSwitcher()">
            <button type="button"
                    @click="toggle()"
                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white/90 text-slate-600 shadow-sm backdrop-blur transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-900/90 dark:text-amber-400 dark:hover:bg-slate-800"
                    :title="isDark ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'">
                <svg x-show="isDark" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
                <svg x-show="!isDark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                </svg>
            </button>
        </div>

        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            @yield('content')
        </main>
    @endguest

    @auth
        @php
            $authUser = auth()->user();
            $initialUnreadCount = $authUser->unreadNotifications()->count();
        @endphp

        <div x-data="{
                sidebarOpen: false,
                sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
                toggleSidebar() {
                    if (window.innerWidth < 1024) {
                        this.sidebarOpen = !this.sidebarOpen;
                    } else {
                        this.sidebarCollapsed = !this.sidebarCollapsed;
                        localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed ? 'true' : 'false');
                        window.dispatchEvent(new CustomEvent('k3-sidebar-toggled'));
                    }
                }
            }"
            class="flex min-h-screen">
            <!-- Mobile Sidebar Backdrop -->
            <div x-show="sidebarOpen"
                 x-cloak
                 x-transition.opacity
                 @click="sidebarOpen = false"
                 class="fixed inset-0 z-40 bg-slate-950/60 backdrop-blur-xs lg:hidden"></div>

            <!-- Left Sidebar (Sticky full-height agar judul brand selalu tetap di atas saat menu di-scroll, dan bisa di-hide di desktop) -->
            <aside class="no-print fixed inset-y-0 left-0 z-50 flex h-screen w-64 flex-shrink-0 flex-col border-r border-slate-200 bg-white transition-all duration-200 ease-in-out lg:sticky lg:top-0 dark:border-slate-800 dark:bg-slate-900"
                   :class="[
                       sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                       sidebarCollapsed ? 'lg:w-0 lg:overflow-hidden lg:border-r-0 lg:opacity-0' : 'lg:w-64 lg:opacity-100'
                   ]">
                <!-- Brand Header (Selalu stay / sticky di atas sidebar) -->
                <div class="flex h-16 flex-shrink-0 items-center justify-between border-b border-slate-200 bg-white px-4 dark:border-slate-800 dark:bg-slate-900">
                    <a href="{{ $authUser->isAuditor() ? route('gemba.index') : route('calendar.index') }}" class="flex items-center gap-2.5">
                        <div class="flex h-10 w-10 flex-shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white p-0.5 shadow-sm ring-1 ring-slate-200 dark:ring-slate-700">
                            <img src="{{ asset('images/logo-k3.jpg') }}"
                                 alt="Logo K3"
                                 class="h-full w-full object-contain">
                        </div>
                        <div class="leading-tight">
                            <div class="text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">
                                K3 &amp; Lingkungan
                            </div>
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                PT. Bevananda Mustika
                            </div>
                        </div>
                    </a>

                    <button type="button"
                            @click="sidebarOpen = false"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:hidden dark:hover:bg-slate-800 dark:hover:text-slate-200"
                            title="Tutup Sidebar">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Sidebar Navigation -->
                <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
                    <!-- Menu Utama -->
                    @php
                        $isMonitoringActive = request()->routeIs('calendar.*', 'accident-reports.*', 'findings.*', 'analytics.*', 'man-hours.*', 'notifications.*');
                        $isGembaActive = request()->routeIs('gemba.*');
                    @endphp
                    <div x-data="{ openMonitoring: @js($isMonitoringActive), openGemba: @js($isGembaActive) }">
                        <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            Menu Utama
                        </div>

                        <div class="space-y-1.5">
                            <!-- Grup 1: Monitoring K3 (Disembunyikan untuk role Auditor) -->
                            @unless($authUser->isAuditor())
                            <div>
                                <button type="button"
                                        @click="openMonitoring = !openMonitoring"
                                        class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition {{ $isMonitoringActive ? 'bg-beva-50/80 text-beva-800 dark:bg-beva-900/30 dark:text-beva-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="h-5 w-5 flex-shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                        <span>Monitoring K3</span>
                                    </span>
                                    <svg class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
                                         :class="openMonitoring ? 'rotate-180' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <div x-show="openMonitoring" x-cloak class="mt-1 ml-3 space-y-1 border-l border-slate-200 pl-2.5 dark:border-slate-800">
                                    <a href="{{ route('calendar.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('calendar.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Kalender K3</span>
                                    </a>

                                    <a href="{{ route('accident-reports.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('accident-reports.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Laporan Kecelakaan Kerja</span>
                                    </a>

                                    <a href="{{ route('findings.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('findings.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                        </svg>
                                        <span>Rekap Temuan</span>
                                    </a>

                                    <a href="{{ route('analytics.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('analytics.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                        </svg>
                                        <span>Grafik &amp; Statistik</span>
                                    </a>

                                    @if($authUser->canManageManHours())
                                        <a href="{{ route('man-hours.index') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('man-hours.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Input Man-Hours</span>
                                        </a>
                                    @endif

                                    <a href="{{ route('notifications.index') }}"
                                       class="flex items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('notifications.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <span class="flex items-center gap-2.5">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                            <span>Notifikasi</span>
                                        </span>
                                        @if($initialUnreadCount > 0)
                                            <span class="inline-flex h-5 min-w-[20px] items-center justify-center rounded-full bg-red-600 px-1.5 text-[10px] font-bold text-white">
                                                {{ $initialUnreadCount > 99 ? '99+' : $initialUnreadCount }}
                                            </span>
                                        @endif
                                    </a>
                                </div>
                            </div>
                            @endunless

                            <!-- Grup 2: Gemba Walk K3 -->
                            <div>
                                <button type="button"
                                        @click="openGemba = !openGemba"
                                        class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition {{ $isGembaActive ? 'bg-beva-50/80 text-beva-800 dark:bg-beva-900/30 dark:text-beva-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                    <span class="flex items-center gap-3">
                                        <svg class="h-5 w-5 flex-shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                        </svg>
                                        <span>Gemba Walk</span>
                                    </span>
                                    <svg class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
                                         :class="openGemba ? 'rotate-180' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <div x-show="openGemba" x-cloak class="mt-1 ml-3 space-y-1 border-l border-slate-200 pl-2.5 dark:border-slate-800">
                                    <a href="{{ route('gemba.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('gemba.index', 'gemba.show', 'gemba.inspect') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Gemba Walk</span>
                                    </a>

                                    <a href="{{ route('gemba.schedules.index') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('gemba.schedules.*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <span>Jadwal Gemba</span>
                                    </a>

                                    <a href="{{ route('gemba.corrective-actions') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('gemba.corrective-actions*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                        <span>Tindakan Korektif</span>
                                    </a>

                                    <a href="{{ route('gemba.analytics') }}"
                                       class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-semibold transition {{ request()->routeIs('gemba.analytics*') ? 'bg-beva-50 text-beva-700 shadow-xs dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <svg class="h-4 w-4 flex-shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                                        </svg>
                                        <span>Grafik &amp; Statistik</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Master & Admin -->
                    @if($authUser->isAdmin())
                        @php
                            $isSettingsGroupActive = request()->routeIs('departments.*', 'users.*', 'settings.*', 'gemba.locations', 'gemba.inspection-items');
                            $isLogsGroupActive = request()->routeIs('audit.*', 'database-backup.*');
                        @endphp
                        <div x-data="{ openSettings: @js($isSettingsGroupActive), openLogs: @js($isLogsGroupActive) }">
                            <div class="px-3 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                Master &amp; Admin
                            </div>

                            <div class="space-y-1.5">
                                <!-- Grup 1: Pengaturan -->
                                <div>
                                    <button type="button"
                                            @click="openSettings = !openSettings"
                                            class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition {{ $isSettingsGroupActive ? 'bg-beva-50/80 text-beva-800 dark:bg-beva-900/30 dark:text-beva-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <span class="flex items-center gap-3">
                                            <svg class="h-5 w-5 flex-shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span>Pengaturan</span>
                                        </span>
                                        <svg class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
                                             :class="openSettings ? 'rotate-180' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>

                                    <div x-show="openSettings" x-cloak class="mt-1 ml-3 space-y-1 border-l border-slate-200 pl-2.5 dark:border-slate-800">
                                        <a href="{{ route('departments.index') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('departments.*') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                            </svg>
                                            <span>Master Departemen</span>
                                        </a>

                                        <a href="{{ route('users.index') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                            </svg>
                                            <span>Master Pengguna</span>
                                        </a>

                                        <a href="{{ route('settings.notifications') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('settings.*') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                            </svg>
                                            <span>Pengaturan Notifikasi</span>
                                        </a>

                                        <a href="{{ route('gemba.locations') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('gemba.locations') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span>Master Lokasi</span>
                                        </a>

                                        <a href="{{ route('gemba.inspection-items') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('gemba.inspection-items') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                            </svg>
                                            <span>Master Item Pemeriksaan</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- Grup 2: LOGS -->
                                <div>
                                    <button type="button"
                                            @click="openLogs = !openLogs"
                                            class="flex w-full items-center justify-between gap-2 rounded-xl px-3 py-2.5 text-sm font-bold transition {{ $isLogsGroupActive ? 'bg-beva-50/80 text-beva-800 dark:bg-beva-900/30 dark:text-beva-200' : 'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                        <span class="flex items-center gap-3">
                                            <svg class="h-5 w-5 flex-shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/>
                                            </svg>
                                            <span>LOGS</span>
                                        </span>
                                        <svg class="h-4 w-4 flex-shrink-0 transition-transform duration-200"
                                             :class="openLogs ? 'rotate-180' : ''"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>

                                    <div x-show="openLogs" x-cloak class="mt-1 ml-3 space-y-1 border-l border-slate-200 pl-2.5 dark:border-slate-800">
                                        <a href="{{ route('audit.index') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('audit.*') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                            </svg>
                                            <span>Audit Trail ISO/K3</span>
                                        </a>

                                        <a href="{{ route('database-backup.index') }}"
                                           class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs sm:text-sm font-medium transition {{ request()->routeIs('database-backup.*') ? 'bg-beva-50 text-beva-700 font-semibold dark:bg-beva-900/40 dark:text-beva-200' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-white' }}">
                                            <svg class="h-4 w-4 flex-shrink-0 opacity-75" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                                            </svg>
                                            <span>Backup &amp; Restore DB</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </nav>

                <!-- Sidebar Footer: User Summary -->
                <div class="flex-shrink-0 border-t border-slate-200 p-3 dark:border-slate-800">
                    <div class="flex items-center gap-2.5 rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-800/70">
                        <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-beva-600 text-xs font-bold text-white">
                            {{ strtoupper(substr($authUser->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ $authUser->name }}</div>
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $authUser->role_label }}@if($authUser->department) • {{ $authUser->department->code }}@endif
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Right Content Area -->
            <div class="flex min-w-0 flex-1 flex-col">
                <!-- Slim Top Header Bar -->
                <header class="no-print sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 dark:border-slate-800 dark:bg-slate-900/95">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button"
                                @click="toggleSidebar()"
                                class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                                :title="sidebarCollapsed ? 'Tampilkan Sidebar' : 'Sembunyikan Sidebar'"
                                aria-label="Toggle Sidebar">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-extrabold text-slate-900 sm:text-base dark:text-white">
                                @yield('title', 'Kalender K3 & Lingkungan')
                            </div>
                        </div>
                    </div>

                    <!-- Right Actions: Light/Dark Toggle, Notification Bell & User Menu -->
                    <div class="flex items-center gap-2 sm:gap-2.5">
                        <!-- Light / Dark Mode Toggle -->
                        <div x-data="themeSwitcher()">
                            <button type="button"
                                    @click="toggle()"
                                    class="flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-amber-400 dark:hover:bg-slate-700 dark:hover:text-amber-300"
                                    :title="isDark ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'"
                                    :aria-label="isDark ? 'Beralih ke Light Mode' : 'Beralih ke Dark Mode'">
                                <svg x-show="isDark" x-cloak class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                                <svg x-show="!isDark" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                </svg>
                            </button>
                        </div>

                        <!-- In-App Notification Bell -->
                        <div x-data="notificationBell({{ $initialUnreadCount }}, '{{ route('notifications.unread-summary') }}', '{{ route('notifications.read-all') }}')"
                             x-init="init()"
                             class="relative">
                            <button type="button"
                                    @click="toggle()"
                                    class="relative flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 dark:hover:text-white"
                                    title="Notifikasi Temuan K3 & Lingkungan">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                <span x-show="unreadCount > 0"
                                      x-cloak
                                      x-text="unreadCount > 99 ? '99+' : unreadCount"
                                      class="absolute -right-1 -top-1 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-white dark:ring-slate-900">
                                </span>
                            </button>

                            <!-- Notification Dropdown -->
                            <div x-show="open"
                                 x-cloak
                                 @click.away="open = false"
                                 x-transition
                                 class="absolute right-0 mt-2 w-80 sm:w-96 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-900">
                                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi Temuan</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="unreadCount > 0 ? `${unreadCount} belum dibaca` : 'Semua sudah dibaca'"></p>
                                    </div>
                                    <button type="button"
                                            x-show="unreadCount > 0"
                                            @click="markAllRead()"
                                            class="text-xs font-semibold text-beva-600 hover:text-beva-700 dark:text-beva-200">
                                        Tandai semua dibaca
                                    </button>
                                </div>

                                <div class="max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-slate-800">
                                    <template x-if="loading">
                                        <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">Memuat notifikasi...</div>
                                    </template>
                                    <template x-if="!loading && items.length === 0">
                                        <div class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada notifikasi temuan.</div>
                                    </template>
                                    <template x-for="item in items" :key="item.id">
                                        <div class="p-3.5 transition hover:bg-slate-50 dark:hover:bg-slate-800/70" :class="!item.is_read ? 'bg-blue-50/40 dark:bg-beva-900/20' : ''">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold uppercase"
                                                              :class="item.status === 'k3_issue' ? 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' : 'bg-orange-100 text-orange-700 dark:bg-orange-900/40 dark:text-orange-300'"
                                                              x-text="item.status === 'k3_issue' ? 'Isu K3' : 'Lingkungan'"></span>
                                                        <span x-show="item.k3_category_label"
                                                              class="inline-flex items-center rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold text-white"
                                                              x-text="item.k3_category_label"></span>
                                                        <span class="text-xs font-bold text-slate-800 dark:text-slate-200" x-text="`${item.department_code} • ${item.record_date_formatted}${item.incident_time ? ' ' + item.incident_time : ''}`"></span>
                                                    </div>
                                                    <p x-show="item.location" class="mt-0.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400" x-text="`Lokasi: ${item.location}`"></p>
                                                    <p class="mt-1 line-clamp-2 text-xs text-slate-600 dark:text-slate-300" x-text="item.notes"></p>
                                                    <div class="mt-1.5 flex items-center gap-3 text-[11px] text-slate-400">
                                                        <span x-text="`Pelapor: ${item.reporter_name}`"></span>
                                                        <span x-text="item.created_at_human"></span>
                                                    </div>
                                                </div>
                                                <span x-show="!item.is_read" class="mt-1 h-2.5 w-2.5 flex-shrink-0 rounded-full bg-beva-600"></span>
                                            </div>
                                            <div class="mt-2 flex items-center gap-3">
                                                <a :href="item.url"
                                                   @click="markOneRead(item, false)"
                                                   class="text-xs font-semibold text-beva-600 hover:underline dark:text-beva-200">
                                                    Buka Detail &rarr;
                                                </a>
                                                <button type="button"
                                                        x-show="!item.is_read"
                                                        @click="markOneRead(item, true)"
                                                        class="text-xs font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200">
                                                    Tandai sudah dibaca
                                                </button>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="border-t border-slate-100 bg-slate-50 px-4 py-2.5 text-center dark:border-slate-800 dark:bg-slate-800/60">
                                    <a href="{{ route('notifications.index') }}" class="text-xs font-semibold text-beva-600 hover:text-beva-700 dark:text-beva-200">
                                        Lihat Semua Notifikasi
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- User Profile Dropdown -->
                        <div x-data="{ open: false }" class="relative">
                            <button type="button" @click="open = !open" @click.away="open = false"
                                    class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
                                <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-beva-600 text-xs font-bold text-white">
                                    {{ strtoupper(substr($authUser->name, 0, 2)) }}
                                </div>
                                <div class="hidden sm:block leading-tight">
                                    <div class="max-w-[140px] truncate text-xs font-bold text-slate-900 dark:text-white">{{ $authUser->name }}</div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $authUser->role_label }}
                                        @if($authUser->department)
                                            • {{ $authUser->department->code }}
                                        @endif
                                    </div>
                                </div>
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open" x-cloak x-transition
                                 class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-900">
                                <div class="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
                                    <p class="truncate text-xs font-bold text-slate-900 dark:text-white">{{ $authUser->name }}</p>
                                    <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $authUser->email }}</p>
                                    <span class="mt-1 inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $authUser->role_label }}
                                        @if($authUser->department)
                                            ({{ $authUser->department->code }})
                                        @endif
                                    </span>
                                </div>
                                <a href="{{ route('profile.password') }}" class="mt-1 block rounded-lg px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">
                                    Ubah Password
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Main Page Content -->
                <main class="flex-1 px-4 py-6 pb-10 sm:px-6 lg:px-8">
                    <div class="mx-auto transition-all duration-200" :class="sidebarCollapsed ? 'max-w-full' : 'max-w-7xl'">
                        <!-- Flash Alerts -->
                        @if(session('success'))
                            <div class="mb-5 flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300">
                                <span>{{ session('success') }}</span>
                            </div>
                        @endif

                        @if(session('error'))
                            <div class="mb-5 flex items-center justify-between rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300">
                                <span>{{ session('error') }}</span>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300">
                                <div class="font-bold">Terdapat kesalahan input:</div>
                                <ul class="mt-1 list-disc pl-5 text-xs space-y-0.5">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @yield('content')
                    </div>
                </main>

                <!-- Sticky Footer (Selalu tampil di bagian bawah layar saat halaman di-scroll) -->
                <footer class="no-print sticky bottom-0 z-20 mt-auto border-t border-slate-200 bg-white/95 py-3 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
                    <div class="mx-auto flex flex-col items-center justify-between gap-1.5 px-4 text-xs text-slate-500 sm:flex-row sm:px-6 lg:px-8 dark:text-slate-400"
                         :class="sidebarCollapsed ? 'max-w-full' : 'max-w-7xl'">
                        <span>&copy; {{ date('Y') }} <strong class="dark:text-slate-200">PT. Bevananda Mustika</strong> — Safety &amp; Environmental Cross Calendar (K3 &amp; Lingkungan)</span>
                        <span>ISO 45001 &amp; ISO 14001 Compliance Monitoring</span>
                    </div>
                </footer>
            </div>
        </div>
    @endauth

    <!-- Global Toast Notification -->
    <div x-data="{ visible: false, message: '', type: 'success', timer: null }"
         @k3-toast.window="
            message = $event.detail.message;
            type = $event.detail.type || 'success';
            visible = true;
            clearTimeout(timer);
            timer = setTimeout(() => visible = false, 4000);
         "
         x-show="visible"
         x-cloak
         x-transition
         class="fixed bottom-5 right-5 z-50 max-w-sm rounded-xl px-4 py-3 text-sm font-semibold text-white shadow-xl"
         :class="{
            'bg-emerald-600': type === 'success',
            'bg-red-600': type === 'error',
            'bg-amber-600': type === 'warning',
            'bg-slate-800 dark:bg-slate-700': type === 'info'
         }">
        <span x-text="message"></span>
    </div>

    <!-- Global Photo Lightbox Modal -->
    <div x-data="{ open: false, url: '', caption: '' }"
         @k3-lightbox-open.window="url = $event.detail.url; caption = $event.detail.caption || ''; open = true;"
         @keydown.escape.window="open = false"
         x-show="open"
         x-cloak
         x-transition.opacity
         class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/90 p-4 backdrop-blur-sm"
         @click.self="open = false">
        <div class="relative flex max-h-[92vh] max-w-5xl flex-col items-center">
            <button type="button"
                    @click="open = false"
                    class="absolute -right-2 -top-11 flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/30"
                    title="Tutup (Esc)">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            <img :src="url" :alt="caption" class="max-h-[82vh] max-w-full rounded-xl object-contain shadow-2xl">
            <div x-show="caption" class="mt-3 rounded-lg bg-black/50 px-4 py-1.5 text-center text-xs font-medium text-white" x-text="caption"></div>
        </div>
    </div>

    <script>
        function themeSwitcher() {
            return {
                isDark: document.documentElement.classList.contains('dark'),
                toggle() {
                    this.isDark = !this.isDark;
                    if (this.isDark) {
                        document.documentElement.classList.add('dark');
                        localStorage.setItem('theme', 'dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                        localStorage.setItem('theme', 'light');
                    }
                    window.dispatchEvent(new CustomEvent('k3-theme-changed', {
                        detail: { theme: this.isDark ? 'dark' : 'light' }
                    }));
                }
            };
        }

        function notificationBell(initialCount, summaryUrl, readAllUrl) {
            return {
                open: false,
                loading: false,
                unreadCount: initialCount,
                items: [],
                init() {
                    setInterval(() => {
                        if (!document.hidden) {
                            this.fetchSummary(false);
                        }
                    }, 60000);
                },
                toggle() {
                    this.open = !this.open;
                    if (this.open) {
                        this.fetchSummary(true);
                    }
                },
                async fetchSummary(showLoading = true) {
                    if (showLoading) this.loading = true;
                    try {
                        const res = await window.axios.get(summaryUrl);
                        this.unreadCount = res.data.unread_count;
                        this.items = res.data.items;
                    } catch (e) {
                        // silent fail on background poll
                    } finally {
                        this.loading = false;
                    }
                },
                async markOneRead(item, stayOpen = true) {
                    if (item.is_read) return;
                    try {
                        const res = await window.axios.post(`/notifications/${item.id}/read`);
                        item.is_read = true;
                        this.unreadCount = res.data.unread_count;
                        if (!stayOpen) this.open = false;
                    } catch (e) {}
                },
                async markAllRead() {
                    try {
                        await window.axios.post(readAllUrl);
                        this.items.forEach(i => i.is_read = true);
                        this.unreadCount = 0;
                    } catch (e) {}
                }
            };
        }
    </script>

    @stack('scripts')
</body>
</html>
