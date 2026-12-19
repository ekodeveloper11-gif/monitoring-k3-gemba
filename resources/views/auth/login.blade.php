@extends('layouts.app')

@section('title', 'Masuk Sistem — Monitoring K3 & Gemba Walk')

@section('content')
<div class="fixed inset-0 z-30 flex h-[100dvh] w-screen items-center justify-center overflow-hidden bg-slate-100 p-3 sm:p-6 dark:bg-slate-950">
    <div class="w-full max-w-5xl max-h-full overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900 grid grid-cols-1 lg:grid-cols-12">

        {{-- Left Panel: Brand & Informasi Tema Aplikasi (Desktop) --}}
        <div class="relative hidden lg:flex lg:col-span-6 flex-col justify-between bg-gradient-to-br from-slate-900 via-beva-900 to-emerald-900 p-8 text-white overflow-hidden">
            <div class="pointer-events-none absolute -top-20 -right-20 h-56 w-56 rounded-full bg-emerald-400/15 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-20 -left-16 h-60 w-60 rounded-full bg-blue-400/15 blur-3xl"></div>

            <div class="relative z-10 space-y-4">
                {{-- Logo Bevananda Besar --}}
                <div class="inline-flex items-center rounded-2xl bg-white px-5 py-3 shadow-xl ring-4 ring-white/15">
                    <img src="{{ asset('images/logo-bevananda.png') }}"
                         alt="Logo PT. Bevananda Mustika"
                         class="h-20 w-auto object-contain">
                </div>

                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500/20 border border-emerald-400/30 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-emerald-200">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        PT. Bevananda Mustika
                    </span>
                    <h1 class="mt-2 text-2xl font-extrabold leading-snug tracking-tight text-white">
                        Sistem Monitoring K3, Lingkungan &amp; Gemba Walk
                    </h1>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-300">
                        Platform terpadu pemantauan keselamatan kerja, pelaporan insiden, statistik K3, dan inspeksi Gemba Walk (K3, Quality, Energi).
                    </p>
                </div>

                {{-- 3 Highlight Fitur Utama (Compact) --}}
                <div class="space-y-2.5 pt-1">
                    <div class="flex items-center gap-3 rounded-xl bg-white/10 border border-white/10 p-2.5 backdrop-blur-xs">
                        <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-emerald-500/25 text-emerald-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Kalender K3 &amp; Mode Layar TV</div>
                            <div class="text-[11px] text-slate-300">Status harian, Hari Tanpa LTI/Fatality &amp; dashboard real-time.</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl bg-white/10 border border-white/10 p-2.5 backdrop-blur-xs">
                        <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-blue-500/25 text-blue-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Laporan Kecelakaan &amp; Indikator K3</div>
                            <div class="text-[11px] text-slate-300">Form BM-F-WM-12 R02, LTIFR, TRIFR, SR &amp; Safe Man-Hours.</div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 rounded-xl bg-white/10 border border-white/10 p-2.5 backdrop-blur-xs">
                        <div class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-amber-500/25 text-amber-300">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-white">Gemba Walk &amp; Tindakan Korektif</div>
                            <div class="text-[11px] text-slate-300">Jadwal rotasi K3, Quality &amp; Energi, foto perbaikan &amp; approval.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 mt-5 flex items-center justify-between border-t border-white/15 pt-3 text-[11px] text-slate-300">
                <span>Utamakan Keselamatan &amp; Kesehatan Kerja</span>
                <span class="font-bold text-emerald-300">Zero Accident</span>
            </div>
        </div>

        {{-- Right Panel: Form Login --}}
        <div class="lg:col-span-6 flex flex-col justify-center p-6 sm:p-8 lg:p-10" x-data="{ showPassword: false }">
            {{-- Logo Bevananda untuk Mobile/Tablet --}}
            <div class="mb-4 flex flex-col items-center text-center lg:hidden">
                <div class="rounded-2xl bg-white px-4 py-2.5 shadow-sm ring-1 ring-slate-200 dark:ring-slate-700">
                    <img src="{{ asset('images/logo-bevananda.png') }}"
                         alt="Logo PT. Bevananda Mustika"
                         class="h-16 w-auto object-contain">
                </div>
                <h1 class="mt-2.5 text-lg font-extrabold text-slate-900 dark:text-white leading-tight">
                    Monitoring K3 &amp; Gemba Walk
                </h1>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">PT. Bevananda Mustika</p>
            </div>

            <div class="mb-5">
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                    Masuk ke Aplikasi
                </h2>
                <p class="mt-0.5 text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                    Silakan login menggunakan email perusahaan dan password Anda.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs sm:text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300">
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Email Perusahaan
                    </label>
                    <div class="relative mt-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/>
                            </svg>
                        </span>
                        <input id="email"
                               name="email"
                               type="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               autocomplete="email"
                               placeholder="nama@bevananda.com"
                               class="form-input-k3 pl-10 py-2">
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Password
                    </label>
                    <div class="relative mt-1">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </span>
                        <input id="password"
                               name="password"
                               :type="showPassword ? 'text' : 'password'"
                               required
                               autocomplete="current-password"
                               placeholder="Masukkan password Anda"
                               class="form-input-k3 pl-10 pr-10 py-2">
                        <button type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                                :title="showPassword ? 'Sembunyikan password' : 'Tampilkan password'">
                            <svg x-show="!showPassword" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            <svg x-show="showPassword" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <label class="inline-flex items-center gap-2 text-xs sm:text-sm text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-beva-600 focus:ring-beva-500 dark:border-slate-600 dark:bg-slate-800">
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Lupa password? Hubungi Admin</span>
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-gradient-to-r from-beva-700 to-emerald-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-beva-600/20 hover:from-beva-800 hover:to-emerald-700 focus:outline-none focus:ring-2 focus:ring-beva-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 transition">
                    Masuk ke Aplikasi →
                </button>
            </form>

            <div class="mt-5 border-t border-slate-100 pt-3 text-center text-[11px] text-slate-400 dark:border-slate-800">
                &copy; {{ date('Y') }} <strong>PT. Bevananda Mustika</strong> • Safety, Environment &amp; Gemba Walk
            </div>
        </div>
    </div>
</div>
@endsection
