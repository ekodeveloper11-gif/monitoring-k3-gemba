@extends('layouts.app')

@section('title', 'Laporan Kecelakaan Kerja (BM-F-WM-12 R02)')

@section('content')
@php
    $authUser = auth()->user();
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-md bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800 dark:bg-red-900/50 dark:text-red-300">
                    Form BM-F-WM-12 R02
                </span>
                <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    ISO 45001
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Laporan Kecelakaan Kerja
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Pencatatan resmi investigasi, kronologi, tindakan perbaikan/pencegahan, dan cetak formulir <strong class="dark:text-slate-200">BM-F-WM-12 R02</strong> PT. Bevananda Mustika.
            </p>
        </div>

        @if($authUser->isAdmin() || $authUser->isPic())
            <div>
                <a href="{{ route('accident-reports.create') }}" class="btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    Buat Laporan Baru
                </a>
            </div>
        @endif
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="card-k3 border-l-4 border-l-beva-600 p-4">
            <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Total Laporan</div>
            <div class="mt-1 text-2xl font-extrabold text-slate-900 dark:text-white">{{ $stats['total'] }}</div>
        </div>
        <div class="card-k3 border-l-4 border-l-orange-500 p-4">
            <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Workplace Incident</div>
            <div class="mt-1 text-2xl font-extrabold text-orange-600 dark:text-orange-400">{{ $stats['workplace'] }}</div>
        </div>
        <div class="card-k3 border-l-4 border-l-sky-500 p-4">
            <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Commuting Accident</div>
            <div class="mt-1 text-2xl font-extrabold text-sky-600 dark:text-sky-400">{{ $stats['commuting'] }}</div>
        </div>
        <div class="card-k3 border-l-4 border-l-red-600 p-4">
            <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Fatality / LTI</div>
            <div class="mt-1 text-2xl font-extrabold text-red-600 dark:text-red-400">{{ $stats['severe'] }}</div>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('accident-reports.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7 lg:items-end">
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Departemen</label>
                <select name="department_id" class="form-input-k3 mt-1">
                    <option value="">Semua Departemen</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>
                            {{ $dept->code }} — {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Bulan</label>
                <select name="month" class="form-input-k3 mt-1">
                    <option value="">Semua Bulan</option>
                    @foreach($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected(request('month') == $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Tahun</label>
                <select name="year" class="form-input-k3 mt-1">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yOpt)
                        <option value="{{ $yOpt }}" @selected(request('year') == $yOpt)>{{ $yOpt }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Klasifikasi</label>
                <select name="accident_classification" class="form-input-k3 mt-1">
                    <option value="">Semua Klasifikasi</option>
                    @foreach($classifications as $code => $label)
                        <option value="{{ $code }}" @selected(request('accident_classification') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Kategori</label>
                <select name="accident_category" class="form-input-k3 mt-1">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $code => $meta)
                        <option value="{{ $code }}" @selected(request('accident_category') === $code)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Cari No / Korban</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="No, nama, lokasi..." class="form-input-k3 mt-1">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('accident-reports.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">No. Laporan &amp; Waktu</th>
                        <th class="px-4 py-3.5">Korban &amp; Dept</th>
                        <th class="px-4 py-3.5">Klasifikasi &amp; Kategori</th>
                        <th class="px-4 py-3.5">Area / Lokasi</th>
                        <th class="px-4 py-3.5">APD</th>
                        <th class="px-4 py-3.5">Pelapor</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($reports as $report)
                        @php
                            $canManage = $authUser->canEditDepartment($report->department_id);
                            $isSevere = in_array($report->accident_category, ['fatality', 'lti'], true);
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <a href="{{ route('accident-reports.show', $report) }}" class="font-mono text-xs font-extrabold text-beva-700 hover:underline dark:text-beva-300">
                                    {{ $report->report_number }}
                                </a>
                                <div class="mt-0.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $report->incident_date->translatedFormat('d M Y') }} • {{ $report->formatted_incident_time }} WIB
                                </div>
                                @if($report->shift)
                                    <div class="text-[11px] text-slate-400">Shift {{ $report->shift }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $report->victim_name }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">{{ $report->victim_position }}</div>
                                <span class="mt-0.5 inline-flex rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-extrabold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    {{ $report->department?->code }} — {{ $report->department?->name }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    {{ $report->accident_classification === 'workplace_incident' ? 'Workplace Incident' : 'Commuting Accident' }}
                                </div>
                                <div class="mt-1">
                                    <span class="inline-flex rounded-md px-2 py-0.5 text-[11px] font-extrabold {{ $isSevere ? 'bg-red-600 text-white' : 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300' }}">
                                        {{ $report->category_label }}
                                    </span>
                                </div>
                            </td>
                            <td class="max-w-[180px] px-4 py-3.5 text-xs text-slate-700 dark:text-slate-300">
                                <div class="font-semibold">{{ $report->area_location }}</div>
                                @if($report->injured_body_part)
                                    <div class="mt-0.5 truncate text-[11px] text-slate-400">Cidera: {{ $report->injured_body_part }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                @if($report->using_ppe)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">Ya</span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300">Tidak</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600 dark:text-slate-400">
                                <div class="font-semibold text-slate-800 dark:text-slate-200">{{ $report->reporter_name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $report->report_date->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('accident-reports.show', $report) }}"
                                       class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                        Detail
                                    </a>
                                    <a href="{{ route('accident-reports.print', ['accidentReport' => $report, 'download' => 1]) }}"
                                       class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/40 dark:text-red-300 dark:hover:bg-red-900/50"
                                       title="Cetak / Unduh PDF BM-F-WM-12 R02">
                                        PDF
                                    </a>
                                    @if($canManage)
                                        <a href="{{ route('accident-reports.edit', $report) }}"
                                           class="rounded-lg border border-beva-200 bg-beva-50 px-2.5 py-1 text-xs font-bold text-beva-700 hover:bg-beva-100 dark:border-beva-800 dark:bg-beva-950/40 dark:text-beva-200">
                                            Edit
                                        </a>
                                        <form method="POST" action="{{ route('accident-reports.destroy', $report) }}"
                                              onsubmit="return confirm('Hapus Laporan Kecelakaan Kerja {{ $report->report_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-red-600 hover:bg-red-50 dark:border-slate-700 dark:bg-slate-800 dark:text-red-400 dark:hover:bg-red-950/40">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada Laporan Kecelakaan Kerja pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-800">
                {{ $reports->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
