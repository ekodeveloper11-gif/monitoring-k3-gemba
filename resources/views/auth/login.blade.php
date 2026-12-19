@extends('layouts.app')

@section('title', 'Masuk Sistem')

@section('content')
<div class="flex min-h-[82vh] items-center justify-center py-8">
    <div class="w-full max-w-md">
        <!-- Brand Header -->
        <div class="mb-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-600 to-beva-700 text-white shadow-lg ring-4 ring-emerald-500/15">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M9 2h6v7h7v6h-7v7H9v-7H2V9h7V2z"/>
                </svg>
            </div>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Safety &amp; Environmental Calendar
            </h1>
            <p class="mt-1 text-sm font-medium text-slate-500 dark:text-slate-400">
                Sistem Monitoring K3 &amp; Lingkungan — <strong class="dark:text-slate-200">PT. Bevananda Mustika</strong>
            </p>
        </div>

        <!-- Login Card -->
        <div class="card-k3 p-6 sm:p-8">
            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Email Perusahaan</label>
                    <input id="email"
                           name="email"
                           type="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="email"
                           placeholder="nama@bevananda.co.id"
                           class="form-input-k3 mt-1.5">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Password</label>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           autocomplete="current-password"
                           placeholder="••••••••"
                           class="form-input-k3 mt-1.5">
                </div>

                <div class="flex items-center justify-between">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-beva-600 focus:ring-beva-500 dark:border-slate-600 dark:bg-slate-800">
                        <span>Ingat saya</span>
                    </label>
                    <span class="text-xs text-slate-400">Hubungi Admin / MR jika lupa password</span>
                </div>

                <button type="submit" class="btn-primary w-full py-2.5 text-base">
                    Masuk ke Aplikasi
                </button>
            </form>

            <!-- @if(app()->environment('local'))
                <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/70 dark:text-slate-300">
                    <div class="font-bold text-slate-800 dark:text-white">Akun Default Seeder (Password: <code class="rounded bg-white px-1 py-0.5 font-mono dark:bg-slate-900 dark:text-emerald-300">password123</code>)</div>
                    <ul class="mt-1.5 space-y-1">
                        <li><strong>Admin / MR:</strong> <code class="font-mono">admin@bevananda.co.id</code></li>
                        <li><strong>PIC Produksi (PD):</strong> <code class="font-mono">pic.pd@bevananda.co.id</code></li>
                        <li><strong>Viewer / Manajemen:</strong> <code class="font-mono">viewer@bevananda.co.id</code></li>
                    </ul>
                </div>
            @endif -->
        </div>
    </div>
</div>
@endsection
