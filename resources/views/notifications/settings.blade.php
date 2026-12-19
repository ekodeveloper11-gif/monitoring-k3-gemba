@extends('layouts.app')

@section('title', 'Pengaturan Notifikasi')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Pengaturan Notifikasi Otomatis</h1>
        <p class="mt-1 text-sm text-slate-500">Aktifkan atau nonaktifkan channel notifikasi (In-App, Email, WhatsApp) saat terjadi temuan Oranye atau Merah.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Channel Toggle Form -->
        <div class="lg:col-span-2 space-y-6">
            <div class="card-k3 p-6">
                <h2 class="text-base font-extrabold text-slate-900">Channel Pengiriman Notifikasi</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pengiriman dijalankan melalui Laravel Queue (<code class="rounded bg-slate-100 px-1 py-0.5">{{ $queueConnection }}</code>) agar proses simpan kalender tetap instan.</p>

                <form method="POST" action="{{ route('settings.notifications.update') }}" class="mt-5 space-y-4">
                    @csrf
                    @method('PUT')

                    <label class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                        <div>
                            <div class="text-sm font-bold text-slate-900">1. Notifikasi In-App (Lonceng Navbar)</div>
                            <div class="mt-0.5 text-xs text-slate-500">Menampilkan badge jumlah temuan belum dibaca di lonceng navbar beserta tautan langsung ke tanggal kejadian.</div>
                        </div>
                        <input type="checkbox" name="in_app_enabled" value="1" @checked($settings->in_app_enabled) class="mt-1 h-5 w-5 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    </label>

                    <label class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                        <div>
                            <div class="text-sm font-bold text-slate-900">2. Notifikasi Email (SMTP / MailMessage)</div>
                            <div class="mt-0.5 text-xs text-slate-500">Mengirim email detail kejadian, pelapor, tautan kalender, serta lampiran foto bukti.</div>
                            <div class="mt-1.5 text-[11px] font-medium text-slate-400">Mailer aktif: <strong>{{ $mailMailer }}</strong> • Pengirim: <strong>{{ $mailFrom }}</strong></div>
                        </div>
                        <input type="checkbox" name="email_enabled" value="1" @checked($settings->email_enabled) class="mt-1 h-5 w-5 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    </label>

                    <label class="flex items-start justify-between gap-4 rounded-xl border border-slate-200 p-4 hover:bg-slate-50">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-slate-900">3. WhatsApp Gateway (HTTP API)</span>
                                @if($waConfigured)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Terkonfigurasi ({{ strtoupper($waDriver) }})</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-700">WA_API_TOKEN Belum Diisi</span>
                                @endif
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">Mengirim pesan format alert K3 via <code>WhatsAppNotificationService</code> (Fonnte / Wablas / Generic API).</div>
                            <div class="mt-1.5 text-[11px] font-mono text-slate-400">Endpoint: {{ $waApiUrl ?: 'Belum diatur di .env (WA_API_URL)' }}</div>
                        </div>
                        <input type="checkbox" name="whatsapp_enabled" value="1" @checked($settings->whatsapp_enabled) class="mt-1 h-5 w-5 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    </label>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-800/60">
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">Pemicu Status Temuan</div>
                        <div class="mt-3 flex flex-col gap-2.5 sm:flex-row sm:gap-6">
                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-orange-700 dark:text-orange-400">
                                <input type="checkbox" name="notify_on_env_issue" value="1" @checked($settings->notify_on_env_issue) class="rounded border-slate-300 text-orange-600 focus:ring-orange-500">
                                <span>Kirim Alert untuk Isu Lingkungan (Oranye)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-sm font-semibold text-red-700 dark:text-red-400">
                                <input type="checkbox" name="notify_on_k3_issue" value="1" @checked($settings->notify_on_k3_issue) class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                <span>Kirim Alert untuk Isu K3 (Merah)</span>
                            </label>
                        </div>
                    </div>

                    <!-- Pengaturan Baseline Date Hari Tanpa LTI / Fatality -->
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label for="lti_baseline_date" class="text-xs font-extrabold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                                Tanggal Mulai Perhitungan Hari Tanpa LTI / Fatality (Baseline Date)
                            </label>
                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300">Opsional</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                            Digunakan sebagai titik awal perhitungan <strong>Hari Tanpa LTI / Fatality</strong> (Kalender K3, Cetak A4, &amp; Mode TV) apabila belum pernah ada laporan LTI/Fatality di database. Kosongkan untuk otomatis mengikuti tanggal pencatatan kalender pertama.
                        </p>
                        <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input type="date"
                                   id="lti_baseline_date"
                                   name="lti_baseline_date"
                                   max="{{ now()->format('Y-m-d') }}"
                                   value="{{ old('lti_baseline_date', $settings->lti_baseline_date?->format('Y-m-d')) }}"
                                   class="form-input-k3 sm:max-w-xs">
                            @if($settings->lti_baseline_date)
                                <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                                    Aktif: sejak {{ $settings->lti_baseline_date->translatedFormat('d F Y') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Pengaturan Auto-Update Status OK (Hijau) untuk Departemen Pilihan -->
                    @php
                        $assignedDeptIds = is_array($settings->auto_ok_department_ids)
                            ? array_map('intval', $settings->auto_ok_department_ids)
                            : $activeDepartments->pluck('id')->map(fn ($id) => (int) $id)->all();
                    @endphp
                    <div id="auto_ok_settings" class="rounded-xl border border-beva-200 bg-beva-50/50 p-4 space-y-4 dark:border-beva-900/60 dark:bg-beva-950/30">
                        <input type="hidden" name="auto_ok_departments_submitted" value="1">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-extrabold uppercase tracking-wider text-beva-800 dark:text-beva-200">
                                        Auto-Update Status OK (Hijau) — Departemen Pilihan
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $settings->auto_ok_enabled ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300' : 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400' }}">
                                        {{ $settings->auto_ok_enabled ? 'AKTIF' : 'NONAKTIF' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                                    Otomatis mengisi status <strong>OK / Hijau</strong> setiap hari pada departemen aktif yang Anda centang di bawah jika belum memiliki catatan kecelakaan/temuan (tidak akan menimpa temuan Merah/Oranye).
                                </p>
                            </div>
                            <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-beva-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-800 shadow-xs dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                                <input type="checkbox" name="auto_ok_enabled" value="1" @checked($settings->auto_ok_enabled) class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                <span>Aktifkan Auto-Update</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="auto_ok_time" class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                    Jam Eksekusi Harian (WIB)
                                </label>
                                <input type="time"
                                       id="auto_ok_time"
                                       name="auto_ok_time"
                                       value="{{ old('auto_ok_time', $settings->auto_ok_time ?: '17:00') }}"
                                       class="form-input-k3 mt-1 font-mono sm:max-w-[160px]">
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Contoh: <code>17:00</code> (setelah jam kerja selesai).</p>
                            </div>

                            <div class="flex flex-col justify-center">
                                <label class="inline-flex items-start gap-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    <input type="checkbox" name="auto_ok_include_weekends" value="1" @checked($settings->auto_ok_include_weekends) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                                    <span>
                                        Termasuk Hari Sabtu &amp; Minggu (Weekend)
                                        <span class="block font-normal text-slate-500 dark:text-slate-400">Jika tidak dicentang, auto-update hanya berjalan di hari kerja (Senin–Jumat).</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <!-- Pilih Departemen yang Di-Assign Auto-Update -->
                        <div class="rounded-xl border border-beva-200/80 bg-white/80 p-3.5 dark:border-slate-800 dark:bg-slate-900/60">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[11px] font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                    Departemen yang Di-Assign Auto-Update ({{ count($assignedDeptIds) }}/{{ $activeDepartmentsCount }} dipilih)
                                </span>
                                <div class="flex items-center gap-2 text-[11px] font-bold">
                                    <button type="button"
                                            onclick="document.querySelectorAll('.auto-ok-dept-cb').forEach(el => el.checked = true)"
                                            class="text-beva-600 hover:underline dark:text-beva-300">
                                        Pilih Semua
                                    </button>
                                    <span class="text-slate-300 dark:text-slate-700">|</span>
                                    <button type="button"
                                            onclick="document.querySelectorAll('.auto-ok-dept-cb').forEach(el => el.checked = false)"
                                            class="text-slate-500 hover:underline dark:text-slate-400">
                                        Kosongkan
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach($activeDepartments as $dept)
                                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs transition hover:border-beva-400 dark:border-slate-700 dark:bg-slate-800/70 dark:hover:border-beva-500">
                                        <input type="checkbox"
                                               name="auto_ok_department_ids[]"
                                               value="{{ $dept->id }}"
                                               @checked(in_array((int) $dept->id, $assignedDeptIds, true))
                                               class="auto-ok-dept-cb h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                                        <span class="min-w-0 truncate">
                                            <strong class="text-slate-900 dark:text-white">{{ $dept->code }}</strong>
                                            <span class="text-slate-500 dark:text-slate-400">— {{ $dept->name }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        @if($settings->auto_ok_last_run_at)
                            <div class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                Terakhir dijalankan otomatis/manual: <strong class="text-slate-700 dark:text-slate-200">{{ $settings->auto_ok_last_run_at->translatedFormat('d F Y H:i') }} WIB</strong>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>

            <!-- Eksekusi Manual Auto-Update OK Sekarang -->
            <div class="card-k3 p-6">
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Jalankan Auto-Update OK Sekarang (Manual)</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Isi otomatis status <strong>OK (Hijau)</strong> untuk seluruh <strong>{{ $activeDepartmentsCount }} departemen aktif</strong> yang belum memiliki catatan pada tanggal pilihan (temuan Merah/Oranye tidak akan tertimpa).
                </p>

                <form method="POST" action="{{ route('settings.auto-ok.run') }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                    @csrf
                    <input type="date"
                           name="target_date"
                           value="{{ now()->format('Y-m-d') }}"
                           max="{{ now()->format('Y-m-d') }}"
                           class="form-input-k3 sm:max-w-xs">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        Jalankan Auto-Update OK Sekarang
                    </button>
                </form>
            </div>

            <!-- Test WhatsApp Gateway -->
            <div class="card-k3 p-6">
                <h2 class="text-base font-extrabold text-slate-900">Uji Koneksi WhatsApp Gateway</h2>
                <p class="mt-0.5 text-xs text-slate-500">Kirim pesan uji coba untuk memastikan <code>WA_API_URL</code> dan <code>WA_API_TOKEN</code> pada file <code>.env</code> berfungsi.</p>

                <form method="POST" action="{{ route('settings.notifications.test-whatsapp') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                    @csrf
                    <input type="text" name="test_phone" value="{{ auth()->user()->phone }}" required placeholder="6281234567890" class="form-input-k3 sm:max-w-xs font-mono">
                    <button type="submit" class="btn-secondary">Kirim Pesan Uji WA</button>
                </form>
            </div>
        </div>

        <!-- Active Notification Subscribers Sidebar -->
        <div class="card-k3 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-900">Penerima Notifikasi Global</h2>
                <span class="rounded-full bg-beva-100 px-2.5 py-0.5 text-xs font-bold text-beva-700">{{ $subscribers->count() }} user</span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Selain daftar di bawah, <strong>PIC Departemen</strong> terkait juga selalu menerima notifikasi untuk departemennya.</p>

            <div class="mt-4 divide-y divide-slate-100">
                @forelse($subscribers as $sub)
                    <div class="py-2.5">
                        <div class="text-xs font-bold text-slate-900">{{ $sub->name }}</div>
                        <div class="text-[11px] text-slate-500">{{ $sub->role_label }} {{ $sub->department ? '• ' . $sub->department->code : '' }}</div>
                        <div class="mt-0.5 flex flex-wrap gap-2 text-[11px] text-slate-400">
                            <span>{{ $sub->email }}</span>
                            @if($sub->phone)
                                <span class="font-mono text-emerald-700">WA: {{ $sub->phone }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400">Belum ada user dengan <code>receive_notifications = true</code>.</div>
                @endforelse
            </div>

            <div class="mt-4 border-t border-slate-100 pt-3">
                <a href="{{ route('users.index') }}" class="text-xs font-bold text-beva-600 hover:underline">
                    Kelola Penerima di Master Pengguna &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
