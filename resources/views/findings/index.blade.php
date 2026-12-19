@extends('layouts.app')

@section('title', 'Rekap Log Kejadian K3 & Lingkungan')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">Rekap Log Kejadian K3 &amp; Lingkungan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Menampilkan 1 baris per kejadian (<strong class="dark:text-slate-200">Isu Lingkungan Oranye</strong> &amp; <strong class="dark:text-slate-200">Isu K3 Merah</strong>) lengkap dengan jam, lokasi, dan foto bukti.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('export.findings', array_merge(request()->query(), ['format' => 'pdf'])) }}" class="btn-secondary text-xs sm:text-sm">
                <svg class="h-4 w-4 text-red-600 dark:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                Ekspor PDF
            </a>
            <a href="{{ route('export.findings', array_merge(request()->query(), ['format' => 'excel'])) }}" class="btn-secondary text-xs sm:text-sm">
                Ekspor Excel (.xls)
            </a>
            <a href="{{ route('export.findings', array_merge(request()->query(), ['format' => 'csv'])) }}" class="btn-secondary text-xs sm:text-sm">
                Ekspor CSV
            </a>
        </div>
    </div>

    <!-- Summary Pills -->
    <div class="grid grid-cols-2 gap-3 sm:max-w-md">
        <div class="card-k3 flex items-center justify-between border-l-4 border-l-orange-500 p-4">
            <div>
                <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Isu Lingkungan</div>
                <div class="mt-1 text-2xl font-extrabold text-orange-600 dark:text-orange-400">{{ $totalEnv }}</div>
            </div>
            <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-700 dark:bg-orange-900/50 dark:text-orange-300">Oranye</span>
        </div>
        <div class="card-k3 flex items-center justify-between border-l-4 border-l-red-600 p-4">
            <div>
                <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Isu K3</div>
                <div class="mt-1 text-2xl font-extrabold text-red-600 dark:text-red-400">{{ $totalK3 }}</div>
            </div>
            <span class="rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300">Merah</span>
        </div>
    </div>

    <!-- Filter Form -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('findings.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7 lg:items-end">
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
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Jenis Isu</label>
                <select name="status" class="form-input-k3 mt-1">
                    <option value="">Oranye &amp; Merah</option>
                    <option value="env_issue" @selected(request('status') === 'env_issue')>Oranye — Isu Lingkungan</option>
                    <option value="k3_issue" @selected(request('status') === 'k3_issue')>Merah — Isu K3</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Kategori K3</label>
                <select name="k3_category" class="form-input-k3 mt-1">
                    <option value="">Semua Keparahan</option>
                    @foreach($k3Categories as $k3Code => $k3Label)
                        <option value="{{ $k3Code }}" @selected(request('k3_category') === $k3Code)>{{ $k3Label }}</option>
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
                <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Cari Lokasi / Catatan</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Kata kunci..." class="form-input-k3 mt-1">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('findings.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Findings List (1 Row Per Incident, clean non-colliding columns + pagination bar) -->
    <div class="card-k3 overflow-hidden">
        <div class="flex flex-col gap-2 border-b border-slate-100 px-4 py-3 text-xs sm:flex-row sm:items-center sm:justify-between dark:border-slate-800">
            <div class="font-medium text-slate-600 dark:text-slate-400">
                @if($findings->total() > 0)
                    Menampilkan <strong class="text-slate-900 dark:text-white">{{ $findings->firstItem() }}–{{ $findings->lastItem() }}</strong>
                    dari <strong class="text-slate-900 dark:text-white">{{ $findings->total() }}</strong> kejadian
                    (Halaman {{ $findings->currentPage() }} dari {{ $findings->lastPage() }})
                @else
                    Menampilkan 0 kejadian
                @endif
            </div>
            <form method="GET" action="{{ route('findings.index') }}" class="flex items-center gap-2">
                @foreach(request()->except(['per_page', 'page']) as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label for="per_page" class="text-slate-500 dark:text-slate-400">Baris/halaman:</label>
                <select id="per_page" name="per_page" onchange="this.form.submit()" class="rounded-lg border-slate-300 bg-white py-1 pl-2 pr-7 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                    @foreach([10, 15, 25, 50] as $opt)
                        <option value="{{ $opt }}" @selected(($perPage ?? 10) == $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-[1040px] w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="w-32 px-4 py-3.5">Tanggal &amp; Jam</th>
                        <th class="w-40 px-4 py-3.5">Departemen</th>
                        <th class="w-44 px-4 py-3.5">Kategori</th>
                        <th class="w-36 px-4 py-3.5">Lokasi</th>
                        <th class="min-w-[220px] px-4 py-3.5">Catatan Kejadian</th>
                        <th class="w-36 px-4 py-3.5">Foto Bukti</th>
                        <th class="w-36 px-4 py-3.5">Pelapor / Audit</th>
                        <th class="w-32 px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($findings as $item)
                        @php
                            $record = $item->safetyRecord;
                            $dept = $record?->department;
                        @endphp
                        <tr class="align-top hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $record?->record_date?->translatedFormat('d M Y') ?? '-' }}</div>
                                <div class="mt-0.5 text-xs text-slate-400">{{ $record?->record_date?->translatedFormat('l') }}</div>
                                @if($item->formatted_time)
                                    <span class="mt-1 inline-block rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $item->formatted_time }} WIB</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $dept?->code }}</span>
                                <div class="mt-1 break-words text-xs leading-snug text-slate-600 dark:text-slate-400">{{ $dept?->name }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($item->isK3Issue())
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700 dark:bg-red-900/50 dark:text-red-300">
                                        <span class="h-2 w-2 flex-shrink-0 rounded-full bg-red-600"></span>
                                        <span>Isu K3</span>
                                    </span>
                                    @if($item->k3_category_label)
                                        <div class="mt-1.5">
                                            <span class="inline-block rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-extrabold leading-tight text-white">
                                                {{ $item->k3_category_label }}
                                            </span>
                                        </div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-700 dark:bg-orange-900/50 dark:text-orange-300">
                                        <span class="h-2 w-2 flex-shrink-0 rounded-full bg-orange-500"></span>
                                        <span>Isu Lingkungan</span>
                                    </span>
                                @endif
                            </td>
                            <td class="break-words px-4 py-3.5 text-xs font-medium leading-snug text-slate-700 dark:text-slate-300">
                                {{ $item->location ?: '-' }}
                            </td>
                            <td class="break-words px-4 py-3.5 text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                                <p class="line-clamp-4">{{ $item->notes ?: '-' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                @if($item->photo_url)
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ $item->photo_url }}"
                                             alt="Foto Bukti {{ $dept?->code }}"
                                             onclick="window.openK3Lightbox('{{ $item->photo_url }}', '{{ e($dept?->code . ' — ' . $record?->record_date?->translatedFormat('d F Y') . ($item->formatted_time ? ' ' . $item->formatted_time : '') . ' (' . $item->category_alert_label . ')') }}')"
                                             class="h-12 w-12 flex-shrink-0 cursor-zoom-in rounded-lg border border-slate-200 object-cover shadow-xs transition hover:scale-105 dark:border-slate-700">
                                        <button type="button"
                                                onclick="window.openK3Lightbox('{{ $item->photo_url }}', '{{ e($dept?->code . ' — ' . $record?->record_date?->translatedFormat('d F Y') . ($item->formatted_time ? ' ' . $item->formatted_time : '') . ' (' . $item->category_alert_label . ')') }}')"
                                                class="text-xs font-bold text-beva-600 hover:underline dark:text-beva-300">
                                            Perbesar
                                        </button>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">Tidak ada</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600 dark:text-slate-400">
                                <div class="break-words font-semibold text-slate-800 dark:text-slate-200">{{ $item->creator?->name ?? '-' }}</div>
                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $item->updated_at?->translatedFormat('d M Y H:i') }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                @if($record)
                                    <a href="{{ route('calendar.index', ['department_id' => $record->department_id, 'month' => $record->record_date->month, 'year' => $record->record_date->year, 'highlight_date' => $record->record_date->format('Y-m-d')]) }}"
                                       class="inline-flex rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-bold text-beva-700 hover:bg-beva-50 dark:border-slate-700 dark:bg-slate-800 dark:text-beva-200 dark:hover:bg-slate-700">
                                        Kalender &rarr;
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Tidak ada kejadian K3 atau Lingkungan pada filter yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination Footer -->
        <div class="border-t border-slate-100 bg-slate-50/60 px-4 py-3 dark:border-slate-800 dark:bg-slate-900/60">
            @if($findings->hasPages())
                {{ $findings->onEachSide(1)->links() }}
            @else
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan seluruh {{ $findings->total() }} data kejadian.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
