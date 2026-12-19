@extends('layouts.app')

@section('title', 'Gemba Walk')

@section('content')
<div x-data="{
        createModalOpen: false,
        selectedCategory: '{{ $category ?: 'k3' }}',
        nextDocMap: @js($nextDocumentNumbers ?? ['k3' => $nextDocumentNumber, 'quality' => $nextDocumentNumber, 'energi' => $nextDocumentNumber])
     }"
     @keydown.escape.window="createModalOpen = false"
     class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                Gemba Walk
            </span>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Daftar Gemba Walk
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Kelola dokumen inspeksi lapangan Gemba K3, Quality, dan Energi (<code>BM/GEM/xxxx</code>), pengisian checklist OK/NOT OK/N/A, dan status approval.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gemba.export.list-pdf', request()->query()) }}"
               class="btn-secondary text-xs sm:text-sm">
                Ekspor PDF
            </a>
            <a href="{{ route('gemba.export.list-excel', request()->query()) }}"
               class="btn-secondary text-xs sm:text-sm">
                Ekspor Excel
            </a>
            <button type="button" @click="createModalOpen = true" class="btn-primary">
                + Buat Gemba
            </button>
        </div>
    </div>

    <!-- Filter -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('gemba.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <select name="category" class="form-input-k3">
                <option value="">Semua Jenis Gemba</option>
                @foreach($categories as $catKey => $catLabel)
                    <option value="{{ $catKey }}" @selected(request('category') === $catKey)>{{ $catLabel }}</option>
                @endforeach
            </select>
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Cari no dokumen, lokasi, auditor..."
                   class="form-input-k3">
            <select name="gemba_location_id" class="form-input-k3">
                <option value="">Semua Lokasi</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected(request('gemba_location_id') == $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
            <select name="department_id" class="form-input-k3">
                <option value="">Semua Departemen</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->code }} — {{ $dept->name }}</option>
                @endforeach
            </select>
            <select name="status" class="form-input-k3">
                <option value="">Semua Status</option>
                @foreach($statuses as $sKey => $sLabel)
                    <option value="{{ $sKey }}" @selected(request('status') === $sKey)>{{ $sLabel }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('gemba.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Tabel Daftar Gemba Walk -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">No Dokumen</th>
                        <th class="px-4 py-3.5">Tanggal</th>
                        <th class="px-4 py-3.5">Lokasi</th>
                        <th class="px-4 py-3.5">Auditor</th>
                        <th class="px-4 py-3.5 text-center">Hasil Checklist</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($gembaWalks as $gw)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-extrabold text-beva-700 dark:text-beva-300">
                                {{ $gw->document_number }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                {{ $gw->inspection_date->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                <div>{{ $gw->location?->name ?? '-' }}</div>
                                @if($gw->department)
                                    <div class="mt-0.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                        Dept: {{ $gw->department->code }} — {{ $gw->department->name }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs font-semibold text-slate-700 dark:text-slate-300">
                                {{ $gw->auditor?->name ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5 text-[11px] font-bold">
                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">{{ $gw->ok_count }} OK</span>
                                    <span class="rounded bg-red-100 px-1.5 py-0.5 text-red-700 dark:bg-red-900/50 dark:text-red-300">{{ $gw->not_ok_count }} NOT OK</span>
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $gw->na_count }} N/A</span>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $gw->status_badge_class }}">
                                    {{ $gw->status_label }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                @php
                                    $canInspectRow = auth()->user()->isAdmin()
                                        || ($gw->status !== 'approved' && ($gw->auditor_id === auth()->id() || $gw->created_by === auth()->id()));
                                @endphp
                                <div class="inline-flex items-center gap-1.5">
                                    @if($canInspectRow)
                                        <a href="{{ route('gemba.inspect', $gw) }}"
                                           class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700">
                                            Isi Gemba
                                        </a>
                                    @endif
                                    <a href="{{ route('gemba.show', $gw) }}"
                                       class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        Detail
                                    </a>
                                    <a href="{{ route('gemba.export.pdf', $gw) }}"
                                       target="_blank"
                                       class="rounded-lg border border-red-200 bg-red-50 px-2 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300"
                                       title="Cetak / Export PDF">
                                        PDF
                                    </a>
                                    <a href="{{ route('gemba.export.excel', $gw) }}"
                                       class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-xs font-bold text-emerald-700 hover:bg-emerald-100 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300"
                                       title="Export Excel">
                                        Excel
                                    </a>
                                    @if(auth()->user()->isAdmin() && $gw->status === 'approved')
                                        <form method="POST"
                                              action="{{ route('gemba.unapprove', $gw) }}"
                                              onsubmit="return confirm('Batalkan persetujuan (Un-approve) dokumen {{ $gw->document_number }}? Status akan kembali ke Pending.')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                                                Un-approve
                                            </button>
                                        </form>
                                    @endif
                                    @if(auth()->user()->isAdmin() || ($gw->created_by === auth()->id() && $gw->status !== 'approved'))
                                        <form method="POST"
                                              action="{{ route('gemba.destroy', $gw) }}"
                                              onsubmit="return confirm('Hapus dokumen Gemba Walk {{ $gw->document_number }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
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
                                Belum ada dokumen Gemba Walk. Klik <strong>+ Buat Gemba Walk</strong> untuk memulai inspeksi pertama.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($gembaWalks->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-800">{{ $gembaWalks->links() }}</div>
        @endif
    </div>

    <!-- Modal Buat Gemba Walk Baru -->
    <div x-show="createModalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.away="createModalOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:border dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Buat Dokumen Gemba Baru</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        No. Dokumen otomatis: <strong class="font-mono text-beva-700 dark:text-beva-300" x-text="nextDocMap[selectedCategory] || '{{ $nextDocumentNumber }}'"></strong>
                    </p>
                </div>
                <button type="button" @click="createModalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>

            @if($locations->isEmpty())
                <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-200">
                    Belum ada <strong>Master Lokasi</strong> aktif. Silakan tambahkan minimal 1 lokasi terlebih dahulu di menu <strong>Pengaturan → Master Lokasi</strong>.
                </div>
            @else
                <form method="POST" action="{{ route('gemba.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="gw_category" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Jenis Gemba <span class="text-red-500">*</span>
                        </label>
                        <select id="gw_category" name="category" x-model="selectedCategory" required class="form-input-k3 mt-1">
                            @foreach($categories as $catKey => $catLabel)
                                <option value="{{ $catKey }}">{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="gw_auditor" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Auditor <span class="text-red-500">*</span>
                        </label>
                        @if(auth()->user()->isAuditor())
                            <input type="hidden" name="auditor_id" value="{{ auth()->id() }}">
                            <input type="text" value="{{ auth()->user()->name }}" disabled class="form-input-k3 mt-1 bg-slate-100 dark:bg-slate-800">
                        @else
                            <select id="gw_auditor" name="auditor_id" required class="form-input-k3 mt-1">
                                @foreach($auditors as $aud)
                                    <option value="{{ $aud->id }}" @selected($aud->id === auth()->id())>{{ $aud->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <div>
                        <label for="gw_location" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Lokasi <span class="text-red-500">*</span>
                        </label>
                        <select id="gw_location" name="gemba_location_id" required class="form-input-k3 mt-1">
                            <option value="">-- Pilih Lokasi Gemba Walk --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="gw_date" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Tanggal <span class="text-red-500">*</span>
                        </label>
                        <input type="date"
                               id="gw_date"
                               name="inspection_date"
                               value="{{ now()->format('Y-m-d') }}"
                               required
                               class="form-input-k3 mt-1">
                    </div>

                    <div>
                        <label for="gw_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            Catatan Umum (Opsional)
                        </label>
                        <textarea id="gw_notes"
                                  name="notes"
                                  rows="2"
                                  placeholder="Catatan singkat agenda/area gemba..."
                                  class="form-input-k3 mt-1"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button type="button" @click="createModalOpen = false" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Buat &amp; Mulai Isi Gemba &rarr;</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
