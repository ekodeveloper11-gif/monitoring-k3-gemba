@extends('layouts.app')

@section('title', 'Detail Laporan ' . $report->report_number)

@section('content')
@php
    $authUser = auth()->user();
    $canManage = $authUser->canEditDepartment($report->department_id);
@endphp

<div class="space-y-6">
    <!-- Top Header & Action Buttons -->
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex rounded-md bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800 dark:bg-red-900/50 dark:text-red-300">
                    BM-F-WM-12 R02
                </span>
                <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 font-mono text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                    {{ $report->report_number }}
                </span>
                <span class="inline-flex rounded-md bg-red-600 px-2 py-0.5 text-xs font-extrabold text-white">
                    {{ $report->category_label }}
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white">
                Laporan Kecelakaan Kerja — {{ $report->victim_name }}
            </h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                {{ $report->department?->display_name }} &bull; Kejadian: {{ $report->incident_date->translatedFormat('l, d F Y') }} pukul {{ $report->formatted_incident_time }} WIB
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('accident-reports.index') }}" class="btn-secondary text-xs sm:text-sm">
                &larr; Daftar
            </a>
            <a href="{{ route('accident-reports.print', $report) }}" target="_blank" class="btn-secondary text-xs sm:text-sm">
                <svg class="h-4 w-4 text-slate-600 dark:text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Pratinjau Cetak PDF
            </a>
            <a href="{{ route('accident-reports.print', ['accidentReport' => $report, 'download' => 1]) }}" class="btn-primary text-xs sm:text-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
                Unduh PDF (BM-F-WM-12)
            </a>
            @if($canManage)
                <a href="{{ route('accident-reports.edit', $report) }}" class="btn-secondary text-xs sm:text-sm">
                    Edit
                </a>
                <form method="POST" action="{{ route('accident-reports.destroy', $report) }}"
                      onsubmit="return confirm('Hapus Laporan Kecelakaan Kerja {{ $report->report_number }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger text-xs sm:text-sm">
                        Hapus
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if($report->safetyIncident && $report->safetyIncident->safetyRecord)
        <div class="flex flex-col gap-2 rounded-2xl border border-beva-200 bg-beva-50/70 px-4 py-3 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-beva-800 dark:bg-beva-950/40">
            <span class="font-semibold text-beva-900 dark:text-beva-200">
                Laporan ini terhubung dengan kejadian Kalender K3 #{{ $report->safetyIncident->id }} ({{ $report->safetyIncident->safetyRecord->record_date->translatedFormat('d F Y') }}).
            </span>
            <a href="{{ route('calendar.index', ['department_id' => $report->safetyIncident->safetyRecord->department_id, 'month' => $report->safetyIncident->safetyRecord->record_date->month, 'year' => $report->safetyIncident->safetyRecord->record_date->year, 'highlight_date' => $report->safetyIncident->safetyRecord->record_date->format('Y-m-d')]) }}"
               class="font-bold text-beva-700 hover:underline dark:text-beva-300">
                Lihat di Kalender K3 &rarr;
            </a>
        </div>
    @endif

    <!-- Sections A & B -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                A. Klasifikasi Kecelakaan Kerja
            </h2>
            <div class="mt-3 space-y-2">
                @foreach($classifications as $code => $label)
                    <div class="flex items-center gap-2.5 rounded-xl border px-3 py-2 text-sm {{ $report->accident_classification === $code ? 'border-beva-500 bg-beva-50 font-bold text-beva-900 dark:border-beva-400 dark:bg-beva-900/40 dark:text-white' : 'border-slate-200 text-slate-500 dark:border-slate-800 dark:text-slate-400' }}">
                        <span class="flex h-5 w-5 items-center justify-center rounded border text-xs font-extrabold {{ $report->accident_classification === $code ? 'border-beva-600 bg-beva-600 text-white' : 'border-slate-300 dark:border-slate-600' }}">
                            {{ $report->accident_classification === $code ? '✓' : '' }}
                        </span>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                B. Kategori Kecelakaan Kerja
            </h2>
            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                @foreach($categories as $code => $meta)
                    <div class="flex items-start gap-2 rounded-xl border px-3 py-2 text-xs {{ $report->accident_category === $code ? 'border-red-500 bg-red-50 text-red-900 dark:border-red-500 dark:bg-red-950/50 dark:text-red-100' : 'border-slate-200 text-slate-500 dark:border-slate-800 dark:text-slate-400' }}">
                        <span class="mt-0.5 flex h-4 w-4 flex-shrink-0 items-center justify-center rounded border text-[10px] font-extrabold {{ $report->accident_category === $code ? 'border-red-600 bg-red-600 text-white' : 'border-slate-300 dark:border-slate-600' }}">
                            {{ $report->accident_category === $code ? '✓' : '' }}
                        </span>
                        <div>
                            <div class="font-extrabold">{{ $meta['label'] }}</div>
                            <div class="text-[11px] opacity-80">{{ $meta['description'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Sections C & D -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                C. Keterangan Tenaga Kerja Penderita
            </h2>
            <dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Nama Lengkap</dt>
                    <dd class="font-bold text-slate-900 dark:text-white">{{ $report->victim_name }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Tanggal Lahir</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->victim_birth_date?->translatedFormat('d F Y') ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Jenis Kelamin</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->gender_label }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Departemen</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->department?->display_name ?? '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Jabatan</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->victim_position }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Status Kepegawaian</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->employment_status_label }}</dd>
                </div>
            </dl>
        </div>

        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                D. Tempat dan Waktu Terjadinya Kecelakaan
            </h2>
            <dl class="mt-4 divide-y divide-slate-100 text-sm dark:divide-slate-800">
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Tempat / Area</dt>
                    <dd class="text-right font-bold text-slate-900 dark:text-white">{{ $report->area_location }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Tanggal &amp; Jam</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">
                        {{ $report->incident_date->translatedFormat('d F Y') }}, {{ $report->formatted_incident_time }} WIB
                        @if($report->shift) (Shift {{ $report->shift }}) @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Bagian Cidera</dt>
                    <dd class="text-right font-semibold text-slate-800 dark:text-slate-200">{{ $report->injured_body_part ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Memakai APD</dt>
                    <dd class="text-right font-semibold">
                        @if($report->using_ppe)
                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">Ya</span>
                        @else
                            <span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300">Tidak</span>
                            @if($report->no_ppe_reason)
                                <div class="mt-1 text-xs text-red-600 dark:text-red-400">Alasan: {{ $report->no_ppe_reason }}</div>
                            @endif
                        @endif
                    </dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Waktu yang Hilang</dt>
                    <dd class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->formatted_lost_time }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Property Rusak</dt>
                    <dd class="text-right font-semibold text-slate-800 dark:text-slate-200">{{ $report->damaged_property ?: '-' }}</dd>
                </div>
                <div class="flex justify-between gap-4 py-2">
                    <dt class="text-slate-500 dark:text-slate-400">Estimasi Kerugian</dt>
                    <dd class="font-bold text-slate-900 dark:text-white">{{ $report->formatted_estimated_loss }}</dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Section E: Kronologi & Penyebab Utama -->
    <div class="card-k3 p-5">
        <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
            E. Kronologi &amp; Penyebab Utama
        </h2>
        <div class="mt-3 whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-sm text-slate-800 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-200">{{ $report->chronology_and_root_cause }}</div>
    </div>

    <!-- Section F: Tindakan Perbaikan & Pencegahan -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                F1. Tindakan Perbaikan (Corrective Action)
            </h2>
            <div class="mt-3 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $report->corrective_action ?: '-' }}</div>
        </div>
        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                F2. Tindakan Pencegahan (Preventive Action)
            </h2>
            <div class="mt-3 whitespace-pre-line text-sm text-slate-700 dark:text-slate-300">{{ $report->preventive_action ?: '-' }}</div>
        </div>
    </div>

    <!-- Section G: Saksi & Lampiran Foto -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <div class="card-k3 p-5">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                G. Saksi
            </h2>
            <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-sm text-slate-800 dark:text-slate-200">
                <li>{{ $report->witness_1 ?: '-' }}</li>
                <li>{{ $report->witness_2 ?: '-' }}</li>
                <li>{{ $report->witness_3 ?: '-' }}</li>
            </ol>

            <div class="mt-6 border-t border-slate-100 pt-4 dark:border-slate-800">
                <div class="text-xs font-bold text-slate-500 dark:text-slate-400">
                    {{ $report->report_city }}, {{ $report->report_date->translatedFormat('d F Y') }}
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
                    <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <div class="text-slate-400">Pelapor</div>
                        <div class="mt-4 font-bold text-slate-900 dark:text-white">{{ $report->reporter_name }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <div class="text-slate-400">Atasan</div>
                        <div class="mt-4 font-bold text-slate-900 dark:text-white">{{ $report->supervisor_name ?: '................' }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-3 dark:border-slate-700">
                        <div class="text-slate-400">Komite K3</div>
                        <div class="mt-4 font-bold text-slate-900 dark:text-white">{{ $report->p2k3_reviewer_name ?: '................' }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-k3 p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                    Lampiran Foto Bukti / Sketsa
                </h2>
                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    {{ count($report->photo_urls) }} foto
                </span>
            </div>
            @if(count($report->photo_urls) > 0)
                <div class="mt-3 grid grid-cols-1 gap-3 {{ count($report->photo_urls) > 1 ? 'sm:grid-cols-2' : '' }}">
                    @foreach($report->photo_urls as $idx => $url)
                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            <img src="{{ $url }}"
                                 alt="Lampiran Foto #{{ $idx + 1 }} — {{ $report->report_number }}"
                                 onclick="window.openK3Lightbox('{{ $url }}', '{{ e($report->report_number . ' — Foto #' . ($idx + 1) . ' (' . $report->victim_name . ')') }}')"
                                 class="{{ count($report->photo_urls) > 1 ? 'h-44' : 'max-h-72' }} w-full cursor-zoom-in object-cover transition hover:opacity-95">
                            <div class="flex items-center justify-between bg-slate-50 px-3 py-1.5 text-[11px] dark:bg-slate-800">
                                <span class="font-semibold text-slate-500 dark:text-slate-400">Foto #{{ $idx + 1 }}</span>
                                <button type="button"
                                        onclick="window.openK3Lightbox('{{ $url }}', '{{ e($report->report_number . ' — Foto #' . ($idx + 1) . ' (' . $report->victim_name . ')') }}')"
                                        class="font-bold text-beva-600 hover:underline dark:text-beva-300">
                                    Perbesar
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-3 rounded-xl border border-dashed border-slate-300 py-12 text-center text-xs text-slate-400 dark:border-slate-700">
                    Tidak ada foto lampiran pada laporan ini.
                </div>
            @endif
        </div>
    </div>

    <!-- Kontak Darurat Komite K3 -->
    <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs dark:border-amber-800/70 dark:bg-amber-950/30">
        <strong class="text-amber-900 dark:text-amber-200">Kontak Darurat Komite K3 PT. Bevananda Mustika:</strong>
        <span class="ml-2 text-amber-800 dark:text-amber-300">
            @foreach($p2k3Contacts as $idx => $contact)
                {{ $contact['name'] }} (<strong>{{ $contact['phone'] }}</strong>){{ $idx < count($p2k3Contacts) - 1 ? '  |  ' : '' }}
            @endforeach
        </span>
    </div>
</div>
@endsection
