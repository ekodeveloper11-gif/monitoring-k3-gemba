@extends('layouts.app')

@section('title', 'Backup & Restore Database (SQL)')

@section('content')
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                    Khusus Admin / MR
                </span>
                <span class="inline-flex items-center rounded-md bg-slate-200 px-2 py-0.5 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    {{ $dbInfo['driver'] }} • {{ $dbInfo['database'] }}
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Backup &amp; Restore Database (SQL)
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Cadangkan seluruh data K3 &amp; Lingkungan ke file <code>.sql</code> secara berkala atau pulihkan database dari file cadangan.
            </p>
        </div>

        <form method="POST" action="{{ route('database-backup.create') }}">
            @csrf
            <input type="hidden" name="download" value="1">
            <button type="submit" class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Download Backup SQL Sekarang
            </button>
        </form>
    </div>

    <!-- Ringkasan Database Aktif -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach($dbInfo['counts'] as $item)
            <div class="card-k3 p-4">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ $item['label'] }}</div>
                <div class="mt-1 text-2xl font-black text-slate-900 dark:text-white">{{ number_format($item['total'], 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-400">baris</div>
            </div>
        @endforeach
    </div>

    <!-- Dua Panel Utama: Backup & Restore -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Panel 1: Buat Backup SQL -->
        <div class="card-k3 flex flex-col justify-between p-5 sm:p-6">
            <div>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Backup Database (.sql)</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Mengekspor seluruh struktur tabel ({{ $dbInfo['tables_count'] }} tabel) dan data ke format SQL standar.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs text-slate-600 space-y-1.5 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                    <div class="flex justify-between">
                        <span>Driver Database:</span>
                        <strong class="font-mono text-slate-900 dark:text-white">{{ $dbInfo['driver'] }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Nama Database:</span>
                        <strong class="font-mono text-slate-900 dark:text-white">{{ $dbInfo['database'] }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Ukuran File DB:</span>
                        <strong class="font-mono text-slate-900 dark:text-white">{{ $dbInfo['file_size_human'] }}</strong>
                    </div>
                    <div class="flex justify-between">
                        <span>Folder Arsip Server:</span>
                        <strong class="font-mono text-slate-900 dark:text-white">storage/app/backups/</strong>
                    </div>
                </div>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-2.5">
                <form method="POST" action="{{ route('database-backup.create') }}">
                    @csrf
                    <input type="hidden" name="download" value="1">
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Buat &amp; Download (.sql)
                    </button>
                </form>

                <form method="POST" action="{{ route('database-backup.create') }}">
                    @csrf
                    <button type="submit" class="btn-secondary text-xs sm:text-sm">
                        <svg class="h-4 w-4 text-beva-600 dark:text-beva-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                        </svg>
                        Simpan Snapshot ke Server
                    </button>
                </form>
            </div>
        </div>

        <!-- Panel 2: Restore Database dari Upload File .sql -->
        <div class="card-k3 p-5 sm:p-6">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Restore Database dari File (.sql)</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Unggah file backup <code>.sql</code> untuk memulihkan seluruh isi database.
                    </p>
                </div>
            </div>

            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                <strong>Perhatian:</strong> Proses restore akan mengganti data saat ini dengan isi file SQL yang diunggah. Sebagai pengaman, sistem <strong>otomatis membuat snapshot backup</strong> (<code>auto-pre-restore-*.sql</code>) tepat sebelum restore dijalankan.
            </div>

            <form method="POST"
                  action="{{ route('database-backup.restore') }}"
                  enctype="multipart/form-data"
                  onsubmit="return confirm('Yakin ingin me-restore database dari file SQL ini? Data saat ini akan diganti (backup pengaman otomatis dibuat sebelumnya).')"
                  class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="backup_file" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Pilih File SQL (.sql) <span class="text-red-500">*</span>
                    </label>
                    <input type="file"
                           id="backup_file"
                           name="backup_file"
                           accept=".sql,.txt"
                           required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-beva-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-beva-700 hover:file:bg-beva-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:file:bg-beva-900/60 dark:file:text-beva-200">
                </div>

                <label class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox"
                           name="confirm_restore"
                           value="1"
                           required
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                    <span>Saya memahami bahwa data database saat ini akan diganti dengan isi file <code>.sql</code> yang saya pilih.</span>
                </label>

                <label class="flex items-start gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                    <input type="checkbox"
                           name="convert_sqlite"
                           value="1"
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    <span>Konversi otomatis <strong>SQLite &rarr; MySQL</strong> jika file yang diunggah adalah dump SQLite.</span>
                </label>

                <div class="flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-xs sm:text-sm font-bold text-white shadow-sm transition hover:bg-red-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Jalankan Restore SQL
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Riwayat File Backup di Server -->
    <div class="card-k3 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Riwayat File Backup di Server</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Daftar arsip <code>.sql</code> yang tersimpan di server. Anda dapat mengunduh, me-restore langsung, atau menghapus file lama.</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                {{ count($backups) }} file tersimpan
            </span>
        </div>

        @if(count($backups) === 0)
            <div class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                Belum ada file backup <code>.sql</code> tersimpan di server. Klik <strong>Buat &amp; Download (.sql)</strong> atau <strong>Simpan Snapshot ke Server</strong> di atas.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs sm:text-sm">
                    <thead class="bg-slate-50 text-[11px] font-extrabold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                        <tr>
                            <th class="px-5 py-3">Nama File Backup</th>
                            <th class="px-4 py-3">Waktu Dibuat</th>
                            <th class="px-4 py-3 text-right">Ukuran</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($backups as $item)
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                <td class="px-5 py-3 font-mono text-xs font-bold text-slate-900 dark:text-white">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span>{{ $item['filename'] }}</span>
                                        @if($item['is_auto'])
                                            <span class="rounded-full bg-amber-100 px-2 py-0.5 font-sans text-[10px] font-bold text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">
                                                Auto Pre-Restore
                                            </span>
                                        @endif
                                        @if($item['dialect'] === 'sqlite')
                                            <span class="rounded-full bg-sky-100 px-2 py-0.5 font-sans text-[10px] font-bold text-sky-800 dark:bg-sky-900/50 dark:text-sky-300">
                                                SQLite
                                            </span>
                                        @elseif($item['dialect'] === 'mysql')
                                            <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-sans text-[10px] font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                                                MySQL
                                            </span>
                                        @endif
                                        @if($item['is_converted'])
                                            <span class="rounded-full bg-beva-100 px-2 py-0.5 font-sans text-[10px] font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                                                Hasil Konversi
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap dark:text-slate-300">
                                    {{ $item['created_at'] }}
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-slate-700 whitespace-nowrap dark:text-slate-300">
                                    {{ $item['size_human'] }}
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('database-backup.download', $item['filename']) }}"
                                           class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300">
                                            Download
                                        </a>

                                        @if($item['dialect'] === 'sqlite')
                                            <form method="POST"
                                                  action="{{ route('database-backup.convert', $item['filename']) }}"
                                                  onsubmit="return confirm('Konversi file SQLite {{ $item['filename'] }} menjadi dump MySQL? File baru akan dibuat tanpa mengubah file asli.')">
                                                @csrf
                                                <button type="submit"
                                                        class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-bold text-sky-700 transition hover:bg-sky-100 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300">
                                                    Konversi ke MySQL
                                                </button>
                                            </form>
                                        @endif

                                        <form method="POST"
                                              action="{{ route('database-backup.restore') }}"
                                              onsubmit="return confirm('Restore database menggunakan file {{ $item['filename'] }}? Sistem akan otomatis membuat backup pengaman sebelum restore.')">
                                            @csrf
                                            <input type="hidden" name="server_filename" value="{{ $item['filename'] }}">
                                            <input type="hidden" name="confirm_restore" value="1">
                                            <button type="submit"
                                                    class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1.5 text-xs font-bold text-amber-800 transition hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300">
                                                Restore
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('database-backup.destroy', $item['filename']) }}"
                                              onsubmit="return confirm('Hapus file backup {{ $item['filename'] }} dari server?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-700 transition hover:bg-red-100 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
