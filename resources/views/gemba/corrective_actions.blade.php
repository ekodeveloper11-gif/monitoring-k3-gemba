@extends('layouts.app')

@section('title', 'Tindakan Korektif Gemba Walk')

@section('content')
<div x-data="correctiveActionsPage()" class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">Tindakan Korektif Gemba Walk</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                @if(auth()->user()->isAdmin())
                    Daftar seluruh temuan <strong>NOT OK</strong> dari Gemba Walk K3 beserta status perbaikan & approval.
                @else
                    Daftar temuan <strong>NOT OK</strong> Gemba Walk K3 yang ditugaskan khusus kepada Anda sebagai PIC Lokasi.
                @endif
            </p>
        </div>
        <a href="{{ route('gemba.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Kembali ke Gemba Walk
        </a>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-300">
            <div class="font-semibold mb-1">Terdapat kesalahan input:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 5 KPI Cards --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Temuan</div>
            <div class="mt-1.5 text-2xl font-bold text-slate-900 dark:text-white">{{ $kpi['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-red-200 dark:border-red-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-red-600 dark:text-red-400">Open</div>
            <div class="mt-1.5 text-2xl font-bold text-red-600 dark:text-red-400">{{ $kpi['open'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">In Progress</div>
            <div class="mt-1.5 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $kpi['in_progress'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">Menunggu Approval</div>
            <div class="mt-1.5 text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $kpi['closed'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/50 p-4 shadow-sm col-span-2 sm:col-span-1">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Approved</div>
            <div class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $kpi['approved'] }}</div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('gemba.corrective-actions') }}"
          class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ auth()->user()->isAdmin() ? '6' : '5' }} gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Jenis Gemba</label>
                <select name="category"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Gemba</option>
                    @foreach($categories as $catKey => $catLabel)
                        <option value="{{ $catKey }}" @selected(request('category') === $catKey)>{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Cari Temuan / Dokumen</label>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="No dokumen, item, catatan..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Lokasi</label>
                <select name="gemba_location_id"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Lokasi</option>
                    @foreach($locations as $loc)
                        <option value="{{ $loc->id }}" @selected((string) request('gemba_location_id') === (string) $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">Status</label>
                <select name="corrective_status"
                        class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('corrective_status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if(auth()->user()->isAdmin())
                <div>
                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">PIC Lokasi</label>
                    <select name="pic_user_id"
                            class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Semua PIC</option>
                        @foreach($pics as $pic)
                            <option value="{{ $pic->id }}" @selected((string) request('pic_user_id') === (string) $pic->id)>{{ $pic->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="flex items-end gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 text-sm font-medium transition">
                    Filter
                </button>
                @if(request()->hasAny(['category', 'search', 'gemba_location_id', 'corrective_status', 'pic_user_id']))
                    <a href="{{ route('gemba.corrective-actions') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 px-3 py-2 text-sm font-medium transition">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Table List (seperti daftar Gemba Walk) --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left">No Dokumen</th>
                        <th class="px-4 py-3 text-left">Lokasi & Temuan Inspeksi</th>
                        <th class="px-4 py-3 text-left">Auditor</th>
                        <th class="px-4 py-3 text-left">PIC Lokasi</th>
                        <th class="px-4 py-3 text-left">Target Selesai</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($findings as $finding)
                        @php
                            $statusBadge = match($finding->corrective_status) {
                                'approved' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                'closed' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border-blue-200 dark:border-blue-800',
                                'in_progress' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300 border-amber-200 dark:border-amber-800',
                                default => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 border-red-200 dark:border-red-800',
                            };
                            $canEdit = auth()->user()->isAdmin() || $finding->corrective_status !== \App\Models\GembaWalkResult::CORRECTIVE_APPROVED;
                            $canApprove = auth()->user()->isAdmin()
                                && $finding->corrective_status !== \App\Models\GembaWalkResult::CORRECTIVE_APPROVED
                                && filled($finding->corrective_action)
                                && count($finding->corrective_photo_urls) > 0;
                            $modalPayload = [
                                'id' => $finding->id,
                                'update_url' => route('gemba.corrective-actions.update', $finding),
                                'document_number' => $finding->gembaWalk->document_number ?? '-',
                                'location' => $finding->gembaWalk->location->name ?? '-',
                                'audit_date' => optional($finding->gembaWalk->inspection_date)->translatedFormat('d M Y') ?? '-',
                                'auditor' => $finding->gembaWalk->auditor->name ?? '-',
                                'pic_name' => $finding->pic->name ?? '-',
                                'item_text' => $finding->templateItem->item_text ?? '-',
                                'notes' => $finding->finding_notes ?? '-',
                                'finding_photos' => $finding->photo_urls,
                                'target_date' => optional($finding->target_date)->format('Y-m-d') ?? '',
                                'corrective_action' => $finding->corrective_action ?? '',
                                'corrective_status' => $finding->corrective_status === 'approved' ? 'closed' : ($finding->corrective_status ?? 'open'),
                                'existing_corrective_photos' => collect($finding->corrective_photo_paths ?? [])->map(fn ($p) => [
                                    'path' => $p,
                                    'url' => \Illuminate\Support\Facades\Storage::url($p),
                                ])->values()->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="px-4 py-3.5 whitespace-nowrap align-top">
                                <div class="font-mono text-xs font-bold text-blue-700 dark:text-blue-400">
                                    {{ $finding->gembaWalk->document_number ?? '-' }}
                                </div>
                                @php
                                    $gCat = $finding->gembaWalk->category ?? 'k3';
                                    $gCatBadge = match($gCat) {
                                        'quality' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                        'energi' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                        default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                                    };
                                @endphp
                                <div class="mt-1">
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold {{ $gCatBadge }}">
                                        {{ $finding->gembaWalk->category_label ?? 'Gemba K3' }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ optional($finding->gembaWalk->inspection_date)->translatedFormat('d M Y') ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 align-top max-w-sm">
                                <div class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    {{ $finding->gembaWalk->location->name ?? '-' }}
                                </div>
                                <div class="font-medium text-slate-900 dark:text-white line-clamp-1 mt-0.5">
                                    {{ $finding->templateItem->item_text ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 mt-0.5">
                                    {{ $finding->finding_notes ?: '-' }}
                                </div>
                                <div class="mt-1.5 flex items-center gap-3 text-[11px] text-slate-500 dark:text-slate-400">
                                    <span>Foto Temuan: <strong>{{ count($finding->photo_urls) }}</strong></span>
                                    <span>Foto Perbaikan: <strong class="{{ count($finding->corrective_photo_urls) > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">{{ count($finding->corrective_photo_urls) }}</strong></span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-top text-slate-700 dark:text-slate-300">
                                {{ $finding->gembaWalk->auditor->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-top text-slate-700 dark:text-slate-300">
                                {{ $finding->pic->name ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-top">
                                @if($finding->target_date)
                                    <span class="text-slate-800 dark:text-slate-200 font-medium">
                                        {{ $finding->target_date->translatedFormat('d M Y') }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum diisi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-top text-center">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                                    {{ $finding->corrective_status_label }}
                                </span>
                                @if($finding->corrective_status === 'approved' && $finding->correctiveApprover)
                                    <div class="text-[11px] text-slate-400 mt-1">
                                        oleh {{ $finding->correctiveApprover->name }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap align-top text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a href="{{ route('gemba.corrective-actions.show', $finding) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 transition">
                                        Detail
                                    </a>
                                    @if($canEdit)
                                        <button type="button"
                                                @click="openModal(@js($modalPayload))"
                                                class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium transition">
                                            {{ $finding->corrective_action ? 'Update' : 'Isi' }}
                                        </button>
                                    @endif
                                    @if($canApprove)
                                        <form method="POST" action="{{ route('gemba.corrective-actions.approve', $finding) }}"
                                              onsubmit="return confirm('Approve tindakan korektif ini?')">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium transition">
                                                Approve
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-10 text-center text-slate-500 dark:text-slate-400">
                                @if(auth()->user()->isAdmin())
                                    Belum ada temuan NOT OK yang sesuai filter saat ini.
                                @else
                                    Saat ini tidak ada temuan Gemba Walk NOT OK yang ditugaskan kepada Anda.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="pt-1">
        {{ $findings->links() }}
    </div>

    {{-- Modal Isi / Update Tindakan Perbaikan --}}
    <div x-show="modalOpen" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
         @keydown.escape.window="closeModal()">
        <div @click.away="closeModal()"
             class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl">
            <div class="sticky top-0 z-10 px-6 py-4 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Tindakan Perbaikan Gemba Walk</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        <span x-text="active.document_number" class="font-mono font-semibold"></span> •
                        <span x-text="active.location"></span> •
                        Auditor: <span x-text="active.auditor" class="font-medium"></span>
                    </p>
                </div>
                <button type="button" @click="closeModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <form :action="active.update_url" method="POST" enctype="multipart/form-data" class="p-6 space-y-5" @submit="return validateForm($event)">
                @csrf
                @method('PUT')

                {{-- Ringkasan Temuan & Foto Temuan --}}
                <div class="rounded-xl bg-red-50/70 dark:bg-red-950/20 border border-red-200/70 dark:border-red-900/40 p-4 space-y-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-red-600 dark:text-red-400">Referensi Temuan Inspeksi</div>
                    <div class="text-sm font-semibold text-slate-900 dark:text-white" x-text="active.item_text"></div>
                    <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line" x-text="active.notes"></p>
                    <template x-if="active.finding_photos.length > 0">
                        <div class="pt-1">
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400 mb-1.5">Foto Temuan:</div>
                            <div class="flex flex-wrap gap-2">
                                <template x-for="(url, i) in active.finding_photos" :key="i">
                                    <button type="button" @click="window.openK3Lightbox(url, 'Foto Temuan #' + (i + 1))"
                                            class="w-16 h-16 rounded-lg overflow-hidden border border-red-200 dark:border-red-800">
                                        <img :src="url" class="w-full h-full object-cover" alt="Foto Temuan">
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Target Selesai & Status --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Target Selesai <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="target_date" x-model="form.target_date" required
                               class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Status Perbaikan <span class="text-red-500">*</span>
                        </label>
                        <select name="corrective_status" x-model="form.corrective_status" required
                                class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500">
                            @foreach($editableStatuses as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Tindakan Perbaikan --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Tindakan Perbaikan <span class="text-red-500">*</span>
                    </label>
                    <textarea name="corrective_action" x-model="form.corrective_action" rows="3" required
                              placeholder="Jelaskan tindakan perbaikan yang telah atau sedang dilakukan..."
                              class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white focus:border-blue-500 focus:ring-blue-500"></textarea>
                </div>

                {{-- Foto Tindakan Perbaikan (Wajib) --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                            Foto Tindakan Perbaikan (Wajib Min. 1 Foto) <span class="text-red-500">*</span>
                        </label>
                        <span class="text-xs text-slate-500 dark:text-slate-400"
                              x-text="(form.existing_photos.length + newFiles.length) + ' foto dilampirkan'"></span>
                    </div>

                    <template x-for="(photo, idx) in form.existing_photos" :key="'ex-' + idx">
                        <input type="hidden" name="existing_corrective_photos[]" :value="photo.path">
                    </template>

                    <input type="file" name="corrective_photos[]" x-ref="submitFileInput" multiple accept="image/*" class="hidden">

                    <div class="flex flex-wrap gap-2">
                        <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition">
                            Ambil Foto (Kamera)
                            <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleFiles($event)">
                        </label>
                        <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition">
                            Pilih File / Galeri (Multi)
                            <input type="file" accept="image/*" multiple class="hidden" @change="handleFiles($event)">
                        </label>
                    </div>

                    <p x-show="photoError" x-text="photoError" class="text-xs font-medium text-red-600 dark:text-red-400"></p>

                    <div class="flex flex-wrap gap-2.5 pt-1" x-show="form.existing_photos.length > 0 || newPreviews.length > 0">
                        <template x-for="(photo, idx) in form.existing_photos" :key="'prev-ex-' + idx">
                            <div class="relative w-20 h-20 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700">
                                <img :src="photo.url" class="w-full h-full object-cover" alt="Foto Perbaikan">
                                <button type="button" @click="removeExistingPhoto(idx)"
                                        class="absolute top-1 right-1 w-5 h-5 rounded-full bg-red-600 text-white text-xs flex items-center justify-center hover:bg-red-700">×</button>
                            </div>
                        </template>
                        <template x-for="(url, idx) in newPreviews" :key="'prev-new-' + idx">
                            <div class="relative w-20 h-20 rounded-xl overflow-hidden border-2 border-emerald-400 dark:border-emerald-600">
                                <img :src="url" class="w-full h-full object-cover" alt="Foto Baru">
                                <button type="button" @click="removeNewPhoto(idx)"
                                        class="absolute top-1 right-1 w-5 h-5 rounded-full bg-red-600 text-white text-xs flex items-center justify-center hover:bg-red-700">×</button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                    <button type="button" @click="closeModal()"
                            class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shadow-sm">
                        Simpan Tindakan Perbaikan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function correctiveActionsPage() {
    return {
        modalOpen: false,
        photoError: '',
        active: {
            id: null,
            update_url: '',
            document_number: '',
            location: '',
            audit_date: '',
            auditor: '',
            pic_name: '',
            item_text: '',
            notes: '',
            finding_photos: [],
        },
        form: {
            target_date: '',
            corrective_action: '',
            corrective_status: 'open',
            existing_photos: [],
        },
        newFiles: [],
        newPreviews: [],

        openModal(payload) {
            this.active = payload;
            this.form = {
                target_date: payload.target_date || '',
                corrective_action: payload.corrective_action || '',
                corrective_status: payload.corrective_status || 'open',
                existing_photos: Array.isArray(payload.existing_corrective_photos)
                    ? payload.existing_corrective_photos.map(p => ({ ...p }))
                    : [],
            };
            this.newFiles = [];
            this.newPreviews.forEach(u => URL.revokeObjectURL(u));
            this.newPreviews = [];
            this.photoError = '';
            this.syncFileInput();
            this.modalOpen = true;
        },

        closeModal() {
            this.modalOpen = false;
        },

        async handleFiles(event) {
            const files = Array.from(event.target.files || []);
            if (!files.length) return;
            this.photoError = '';

            for (const rawFile of files) {
                let processed = rawFile;
                if (typeof window.compressK3Image === 'function') {
                    try {
                        const res = await window.compressK3Image(rawFile);
                        processed = res instanceof File
                            ? res
                            : (res && res.file instanceof File ? res.file : rawFile);
                    } catch (e) {
                        processed = rawFile;
                    }
                }
                this.newFiles.push(processed);
                this.newPreviews.push(URL.createObjectURL(processed));
            }
            this.syncFileInput();
            event.target.value = '';
        },

        removeExistingPhoto(index) {
            this.form.existing_photos.splice(index, 1);
        },

        removeNewPhoto(index) {
            const url = this.newPreviews[index];
            if (url) URL.revokeObjectURL(url);
            this.newFiles.splice(index, 1);
            this.newPreviews.splice(index, 1);
            this.syncFileInput();
        },

        syncFileInput() {
            if (!this.$refs.submitFileInput) return;
            const dt = new DataTransfer();
            this.newFiles.forEach(f => dt.items.add(f));
            this.$refs.submitFileInput.files = dt.files;
        },

        validateForm(event) {
            const totalPhotos = this.form.existing_photos.length + this.newFiles.length;
            if (totalPhotos < 1) {
                event.preventDefault();
                this.photoError = 'Minimal 1 foto tindakan perbaikan wajib diunggah.';
                return false;
            }
            this.photoError = '';
            return true;
        },
    };
}
</script>
@endpush
@endsection
