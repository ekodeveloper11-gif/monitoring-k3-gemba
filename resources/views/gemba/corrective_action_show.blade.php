@extends('layouts.app')

@section('title', 'Detail Tindakan Korektif')

@section('content')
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
    $existingPhotos = collect($finding->corrective_photo_paths ?? [])->map(fn ($p) => [
        'path' => $p,
        'url' => \Illuminate\Support\Facades\Storage::url($p),
    ])->values()->all();
@endphp

<div x-data="correctiveDetailPage(@js($existingPhotos))" class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('gemba.corrective-actions') }}"
                   class="text-xs font-medium text-blue-600 dark:text-blue-400 hover:underline">
                    ← Daftar Tindakan Korektif
                </a>
                <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">
                    {{ $finding->gembaWalk->document_number ?? '-' }}
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusBadge }}">
                    {{ $finding->corrective_status_label }}
                </span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight mt-1.5">
                Detail Tindakan Korektif
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Lokasi: <strong>{{ $finding->gembaWalk->location->name ?? '-' }}</strong> •
                Tanggal Audit: {{ optional($finding->gembaWalk->inspection_date)->translatedFormat('d M Y') ?? '-' }} •
                Auditor: <strong>{{ $finding->gembaWalk->auditor->name ?? '-' }}</strong> •
                PIC Lokasi: <strong>{{ $finding->pic->name ?? '-' }}</strong>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if($canEdit)
                <button type="button" @click="modalOpen = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold transition shadow-sm">
                    {{ $finding->corrective_action ? 'Update Tindakan Perbaikan' : 'Isi Tindakan Perbaikan' }}
                </button>
            @endif

            @if(auth()->user()->isAdmin())
                @if($canApprove)
                    <form method="POST" action="{{ route('gemba.corrective-actions.approve', $finding) }}"
                          onsubmit="return confirm('Approve tindakan korektif ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition shadow-sm">
                            Approve
                        </button>
                    </form>
                @elseif($finding->corrective_status === \App\Models\GembaWalkResult::CORRECTIVE_APPROVED)
                    <form method="POST" action="{{ route('gemba.corrective-actions.unapprove', $finding) }}"
                          onsubmit="return confirm('Batalkan approval tindakan korektif ini?')">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold transition shadow-sm">
                            Batalkan Approval
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 dark:border-red-800/60 bg-red-50 dark:bg-red-900/20 p-4 text-sm text-red-700 dark:text-red-300">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($finding->corrective_status === 'approved')
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/30 p-4 text-sm text-emerald-800 dark:text-emerald-300 flex flex-wrap items-center justify-between gap-2">
            <div>
                <strong>Approved</strong> oleh <strong>{{ $finding->correctiveApprover->name ?? 'Admin' }}</strong>
                @if($finding->corrective_approved_at)
                    pada {{ $finding->corrective_approved_at->translatedFormat('d M Y H:i') }} WIB
                @endif
            </div>
        </div>
    @endif

    {{-- 2-Column Detail --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Left: Temuan Inspeksi --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-4">
            <div class="text-xs font-bold uppercase tracking-wider text-red-600 dark:text-red-400">
                1. Temuan Inspeksi (NOT OK)
            </div>
            <div class="rounded-xl bg-red-50/70 dark:bg-red-950/20 border border-red-100 dark:border-red-900/40 p-4 space-y-2">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Kategori: <strong>{{ $finding->template->title ?? '-' }}</strong>
                </div>
                <div class="text-base font-semibold text-slate-900 dark:text-white">
                    {{ $finding->templateItem->item_text ?? '-' }}
                </div>
                <p class="text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $finding->finding_notes ?: '-' }}</p>
            </div>

            <div>
                <div class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2">
                    Foto Temuan ({{ count($finding->photo_urls) }})
                </div>
                @if(count($finding->photo_urls) > 0)
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                        @foreach($finding->photo_urls as $idx => $url)
                            <button type="button"
                                    onclick="window.openK3Lightbox('{{ $url }}', 'Foto Temuan #{{ $idx + 1 }}')"
                                    class="aspect-square rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 hover:ring-2 hover:ring-red-500 transition">
                                <img src="{{ $url }}" alt="Foto Temuan" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="text-xs text-slate-400 italic">Tidak ada foto temuan.</div>
                @endif
            </div>
        </div>

        {{-- Right: Tindakan Perbaikan --}}
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-5 shadow-sm space-y-4">
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                2. Tindakan Perbaikan
            </div>
            <div class="rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/70 p-4 space-y-3">
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block">Target Selesai</span>
                        <strong class="text-sm text-slate-900 dark:text-white">
                            {{ $finding->target_date ? $finding->target_date->translatedFormat('d M Y') : 'Belum ditentukan' }}
                        </strong>
                    </div>
                    <div>
                        <span class="text-slate-500 dark:text-slate-400 block">Diperbarui Oleh</span>
                        <strong class="text-sm text-slate-900 dark:text-white">
                            {{ $finding->correctiveUpdater->name ?? '-' }}
                        </strong>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-200 dark:border-slate-700">
                    <span class="text-xs text-slate-500 dark:text-slate-400 block mb-1">Uraian Tindakan Perbaikan</span>
                    @if($finding->corrective_action)
                        <p class="text-sm text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $finding->corrective_action }}</p>
                    @else
                        <p class="text-sm text-slate-400 italic">Belum ada tindakan perbaikan yang diisi.</p>
                    @endif
                </div>
            </div>

            <div>
                <div class="text-xs font-semibold text-slate-600 dark:text-slate-400 mb-2">
                    Foto Tindakan Perbaikan ({{ count($finding->corrective_photo_urls) }})
                </div>
                @if(count($finding->corrective_photo_urls) > 0)
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                        @foreach($finding->corrective_photo_urls as $idx => $url)
                            <button type="button"
                                    onclick="window.openK3Lightbox('{{ $url }}', 'Foto Perbaikan #{{ $idx + 1 }}')"
                                    class="aspect-square rounded-xl overflow-hidden border border-emerald-200 dark:border-emerald-800 hover:ring-2 hover:ring-emerald-500 transition">
                                <img src="{{ $url }}" alt="Foto Perbaikan" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="text-xs text-amber-600 dark:text-amber-400 italic">Belum ada foto tindakan perbaikan (wajib diisi).</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Update Tindakan Perbaikan --}}
    @if($canEdit)
        <div x-show="modalOpen" x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
             @keydown.escape.window="modalOpen = false">
            <div @click.away="modalOpen = false"
                 class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shadow-2xl">
                <div class="sticky top-0 z-10 px-6 py-4 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900 dark:text-white">Isi / Update Tindakan Perbaikan</h2>
                    <button type="button" @click="modalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">✕</button>
                </div>

                <form action="{{ route('gemba.corrective-actions.update', $finding) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-5" @submit="return validateForm($event)">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_to" value="show">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Target Selesai <span class="text-red-500">*</span>
                            </label>
                            <input type="date" name="target_date" value="{{ old('target_date', optional($finding->target_date)->format('Y-m-d')) }}" required
                                   class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Status Perbaikan <span class="text-red-500">*</span>
                            </label>
                            @php $selectedStatus = old('corrective_status', $finding->corrective_status === 'approved' ? 'closed' : ($finding->corrective_status ?? 'open')); @endphp
                            <select name="corrective_status" required
                                    class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">
                                @foreach($editableStatuses as $key => $label)
                                    <option value="{{ $key }}" @selected($selectedStatus === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            Tindakan Perbaikan <span class="text-red-500">*</span>
                        </label>
                        <textarea name="corrective_action" rows="3" required
                                  class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2.5 text-sm text-slate-900 dark:text-white">{{ old('corrective_action', $finding->corrective_action) }}</textarea>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 dark:text-slate-300">
                                Foto Tindakan Perbaikan (Wajib Min. 1 Foto) <span class="text-red-500">*</span>
                            </label>
                            <span class="text-xs text-slate-500" x-text="(existingPhotos.length + newFiles.length) + ' foto'"></span>
                        </div>

                        <template x-for="(photo, idx) in existingPhotos" :key="'ex-' + idx">
                            <input type="hidden" name="existing_corrective_photos[]" :value="photo.path">
                        </template>
                        <input type="file" name="corrective_photos[]" x-ref="submitFileInput" multiple accept="image/*" class="hidden">

                        <div class="flex flex-wrap gap-2">
                            <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer transition">
                                Ambil Foto (Kamera)
                                <input type="file" accept="image/*" capture="environment" class="hidden" @change="handleFiles($event)">
                            </label>
                            <label class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold cursor-pointer transition">
                                Pilih File / Galeri (Multi)
                                <input type="file" accept="image/*" multiple class="hidden" @change="handleFiles($event)">
                            </label>
                        </div>

                        <p x-show="photoError" x-text="photoError" class="text-xs font-medium text-red-600"></p>

                        <div class="flex flex-wrap gap-2.5 pt-1" x-show="existingPhotos.length > 0 || newPreviews.length > 0">
                            <template x-for="(photo, idx) in existingPhotos" :key="'p-ex-' + idx">
                                <div class="relative w-20 h-20 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700">
                                    <img :src="photo.url" class="w-full h-full object-cover" alt="Foto">
                                    <button type="button" @click="existingPhotos.splice(idx, 1)"
                                            class="absolute top-1 right-1 w-5 h-5 rounded-full bg-red-600 text-white text-xs">×</button>
                                </div>
                            </template>
                            <template x-for="(url, idx) in newPreviews" :key="'p-new-' + idx">
                                <div class="relative w-20 h-20 rounded-xl overflow-hidden border-2 border-emerald-400">
                                    <img :src="url" class="w-full h-full object-cover" alt="Foto Baru">
                                    <button type="button" @click="removeNewPhoto(idx)"
                                            class="absolute top-1 right-1 w-5 h-5 rounded-full bg-red-600 text-white text-xs">×</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-end gap-2">
                        <button type="button" @click="modalOpen = false"
                                class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-medium text-slate-700 dark:text-slate-300">Batal</button>
                        <button type="submit"
                                class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

@push('scripts')
<script>
function correctiveDetailPage(initialPhotos) {
    return {
        modalOpen: false,
        photoError: '',
        existingPhotos: Array.isArray(initialPhotos) ? initialPhotos : [],
        newFiles: [],
        newPreviews: [],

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
            if ((this.existingPhotos.length + this.newFiles.length) < 1) {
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
