@extends('layouts.app')

@section('title', 'Detail Gemba Walk — ' . $gembaWalk->document_number)

@section('content')
@php
    $okCount = $gembaWalk->results->where('result', 'ok')->count();
    $notOkCount = $gembaWalk->results->where('result', 'not_ok')->count();
    $naCount = $gembaWalk->results->where('result', 'na')->count();
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('gemba.index') }}" class="text-xs font-bold text-beva-600 hover:underline dark:text-beva-300">&larr; Daftar Gemba Walk</a>
                <span class="font-mono text-xs font-extrabold rounded-md bg-beva-100 px-2 py-0.5 text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                    {{ $gembaWalk->document_number }}
                </span>
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $gembaWalk->status_badge_class }}">
                    {{ $gembaWalk->status_label }}
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Detail Gemba Walk — {{ $gembaWalk->location?->name }}
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Auditor: <strong class="text-slate-800 dark:text-slate-200">{{ $gembaWalk->auditor?->name }}</strong>
                &bull; Tanggal: <strong class="text-slate-800 dark:text-slate-200">{{ $gembaWalk->inspection_date->translatedFormat('d F Y') }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gemba.export.pdf', $gembaWalk) }}"
               target="_blank"
               class="btn-secondary text-xs sm:text-sm">
                Export PDF
            </a>
            <a href="{{ route('gemba.export.excel', $gembaWalk) }}"
               class="btn-secondary text-xs sm:text-sm">
                Export Excel
            </a>
            @php
                $canInspectDetail = auth()->user()->isAdmin()
                    || ($gembaWalk->status !== 'approved' && ($gembaWalk->auditor_id === auth()->id() || $gembaWalk->created_by === auth()->id()));
            @endphp
            @if($canInspectDetail)
                <a href="{{ route('gemba.inspect', $gembaWalk) }}" class="btn-primary text-xs sm:text-sm">
                    Isi / Edit Checklist Gemba
                </a>
            @endif
            @if(auth()->user()->isAdmin() && $gembaWalk->status === 'approved')
                <form method="POST"
                      action="{{ route('gemba.unapprove', $gembaWalk) }}"
                      onsubmit="return confirm('Batalkan persetujuan (Un-approve) dokumen {{ $gembaWalk->document_number }}? Status akan kembali ke Pending.')">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2 text-xs sm:text-sm font-bold text-amber-800 shadow-xs transition hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300">
                        Un-approve Dokumen
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- 3 Ringkasan Hasil -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="card-k3 p-4 text-center">
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">OK</div>
            <div class="mt-1 text-3xl font-black text-emerald-600 dark:text-emerald-400">{{ $okCount }}</div>
        </div>
        <div class="card-k3 p-4 text-center">
            <div class="text-xs font-bold uppercase tracking-wider text-red-600 dark:text-red-400">NOT OK (Temuan)</div>
            <div class="mt-1 text-3xl font-black text-red-600 dark:text-red-400">{{ $notOkCount }}</div>
        </div>
        <div class="card-k3 p-4 text-center">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">N/A</div>
            <div class="mt-1 text-3xl font-black text-slate-600 dark:text-slate-300">{{ $naCount }}</div>
        </div>
    </div>

    <!-- Panel Approval (Khusus Admin / MR) -->
    @if(auth()->user()->isAdmin())
        <div class="card-k3 p-5">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                Approval &amp; Status Dokumen (Admin / MR)
            </h2>
            <form method="POST" action="{{ route('gemba.status.update', $gembaWalk) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
                @csrf
                @method('PATCH')
                <div class="sm:col-span-3">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400">Status</label>
                    <select name="status" class="form-input-k3 mt-1 font-semibold">
                        @foreach($statuses as $sKey => $sLabel)
                            <option value="{{ $sKey }}" @selected($gembaWalk->status === $sKey)>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-6">
                    <label class="block text-xs font-bold text-slate-500 dark:text-slate-400">Catatan Review (Opsional)</label>
                    <input type="text"
                           name="review_notes"
                           value="{{ old('review_notes', $gembaWalk->review_notes) }}"
                           placeholder="Contoh: Disetujui, lanjutkan tindak lanjut temuan NOT OK..."
                           class="form-input-k3 mt-1">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="btn-primary w-full">Simpan Status</button>
                </div>
            </form>
            @if($gembaWalk->reviewer)
                <div class="mt-2 text-xs text-slate-500 dark:text-slate-400">
                    Terakhir direview oleh <strong>{{ $gembaWalk->reviewer->name }}</strong> pada {{ $gembaWalk->reviewed_at?->translatedFormat('d M Y H:i') }} WIB.
                </div>
            @endif
        </div>
    @endif

    <!-- Rincian Hasil per Kelompok Pemeriksaan -->
    @if($groupedResults->isEmpty())
        <div class="card-k3 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
            Checklist pemeriksaan belum diisi. Klik <strong>Isi / Edit Checklist Gemba</strong> di atas untuk mulai mengisi.
        </div>
    @else
        @foreach($groupedResults as $templateId => $items)
            @php $tpl = $items->first()?->template; @endphp
            <div class="card-k3 overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-3 dark:border-slate-800 dark:bg-slate-800/60">
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">{{ $tpl?->title ?? 'Item Pemeriksaan' }}</h3>
                </div>
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($items as $idx => $res)
                        <div class="p-4 sm:p-5 {{ $res->result === 'not_ok' ? 'bg-red-50/40 dark:bg-red-950/20' : '' }}">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $idx + 1 }}. {{ $res->templateItem?->item_text ?? '-' }}
                                </div>
                                @if($res->result === 'ok')
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-extrabold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">OK</span>
                                @elseif($res->result === 'not_ok')
                                    <span class="rounded-full bg-red-600 px-2.5 py-0.5 text-xs font-extrabold text-white">NOT OK</span>
                                @else
                                    <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-extrabold text-slate-600 dark:bg-slate-800 dark:text-slate-300">N/A</span>
                                @endif
                            </div>

                            @if($res->result === 'not_ok')
                                <div class="mt-2.5 rounded-xl border border-red-200 bg-white p-3 text-xs text-slate-700 dark:border-red-900/60 dark:bg-slate-900 dark:text-slate-200">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="font-bold text-red-700 dark:text-red-400">Catatan Temuan:</div>
                                        @if($res->pic)
                                            <span class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-[11px] font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                                                PIC Lokasi: {{ $res->pic->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 whitespace-pre-line">{{ $res->finding_notes }}</p>

                                    @if(!empty($res->photo_urls))
                                        <div class="mt-3 flex flex-wrap gap-2">
                                            @foreach($res->photo_urls as $pIdx => $url)
                                                <img src="{{ $url }}"
                                                     alt="Foto Temuan {{ $pIdx + 1 }}"
                                                     onclick="window.openK3Lightbox('{{ $url }}', '{{ addslashes($gembaWalk->document_number . ' • ' . ($res->templateItem?->item_text ?? '')) }}')"
                                                     class="h-20 w-20 cursor-zoom-in rounded-xl border border-slate-200 object-cover shadow-xs transition hover:scale-105 dark:border-slate-700">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
