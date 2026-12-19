@extends('layouts.app')

@section('title', 'Isi Gemba Walk — ' . $gembaWalk->document_number)

@section('content')
@php
    $initialStates = [];
    foreach ($templates as $tpl) {
        foreach ($tpl->items as $item) {
            $res = $existingResults->get($item->id);
            $oldRes = old("results.{$item->id}", $res?->result ?? 'ok');
            $oldNote = old("finding_notes.{$item->id}", $res?->finding_notes ?? '');
            $oldPicId = old("pic_user_ids.{$item->id}", $res?->pic_user_id ?? ($locationPics->count() === 1 ? $locationPics->first()->id : ''));
            $existingPhotos = [];
            if ($res && is_array($res->photo_paths)) {
                foreach ($res->photo_paths as $p) {
                    $existingPhotos[] = [
                        'path' => $p,
                        'url' => \Illuminate\Support\Facades\Storage::disk('public')->url($p),
                    ];
                }
            }
            $initialStates[$item->id] = [
                'result' => $oldRes,
                'note' => $oldNote,
                'picId' => (string) $oldPicId,
                'existingPhotos' => $existingPhotos,
                'newPreviews' => [],
            ];
        }
    }
    $defaultTemplateId = old('selected_template_id');
    if (! $defaultTemplateId && $existingResults->isNotEmpty()) {
        $defaultTemplateId = (string) $existingResults->first()->inspection_template_id;
    }
    if (! $defaultTemplateId && $templates->count() === 1) {
        $defaultTemplateId = (string) $templates->first()->id;
    }
@endphp

<div x-data="gembaInspectApp({
        initialStates: @js($initialStates),
        initialTemplateId: @js((string) ($defaultTemplateId ?? ''))
    })" class="space-y-6">
    <!-- Header Dokumen -->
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
                Pengisian Checklist Gemba Walk
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Lokasi: <strong class="text-slate-800 dark:text-slate-200">{{ $gembaWalk->location?->name }}</strong>
                &bull; Auditor: <strong class="text-slate-800 dark:text-slate-200">{{ $gembaWalk->auditor?->name }}</strong>
                &bull; Tanggal: <strong class="text-slate-800 dark:text-slate-200">{{ $gembaWalk->inspection_date->translatedFormat('d F Y') }}</strong>
            </p>
        </div>

        <a href="{{ route('gemba.show', $gembaWalk) }}" class="btn-secondary text-xs sm:text-sm">
            Lihat Detail Dokumen
        </a>
    </div>

    @if($templates->isEmpty())
        <div class="card-k3 p-8 text-center">
            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada Master Item Pemeriksaan yang aktif.</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Silakan tambahkan item pemeriksaan terlebih dahulu di menu <strong>Pengaturan → Master Item Pemeriksaan</strong>.</p>
        </div>
    @else
        <form method="POST"
              action="{{ route('gemba.inspect.save', $gembaWalk) }}"
              enctype="multipart/form-data"
              class="space-y-6">
            @csrf
            <input type="hidden" name="action_status" x-model="actionStatus">

            <!-- Dropdown Pilih Judul Item Pemeriksaan -->
            <div class="card-k3 p-5">
                <label for="selected_template_id" class="block text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                    Pilih Judul Item Pemeriksaan <span class="text-red-500">*</span>
                </label>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    Pilih salah satu kelompok pemeriksaan di bawah ini untuk menampilkan daftar checklist-nya.
                </p>
                <select id="selected_template_id"
                        name="selected_template_id"
                        x-model="selectedTemplateId"
                        required
                        class="form-input-k3 mt-2 font-semibold sm:max-w-xl">
                    <option value="">-- Pilih Judul Item Pemeriksaan --</option>
                    @foreach($templates as $tpl)
                        <option value="{{ $tpl->id }}">
                            {{ $tpl->title }} ({{ $tpl->items->count() }} item)
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Panduan jika belum memilih -->
            <div x-show="!selectedTemplateId"
                 class="card-k3 border-dashed p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                Silakan pilih <strong>Judul Item Pemeriksaan</strong> pada dropdown di atas untuk mulai mengisi checklist Gemba Walk.
            </div>

            @foreach($templates as $tplIdx => $tpl)
                <fieldset x-show="String(selectedTemplateId) === '{{ $tpl->id }}'"
                          x-cloak
                          :disabled="String(selectedTemplateId) !== '{{ $tpl->id }}'"
                          class="card-k3 overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-800/60">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-extrabold text-slate-900 dark:text-white">
                                    {{ $tpl->title }}
                                </h2>
                                @if($tpl->description)
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $tpl->description }}</p>
                                @endif
                            </div>
                            <span class="rounded-lg bg-beva-100 px-2.5 py-1 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                                {{ $tpl->items->count() }} item
                            </span>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($tpl->items as $iIdx => $item)
                            <div class="p-4 sm:p-5 space-y-3"
                                 :class="states[{{ $item->id }}]?.result === 'not_ok' ? 'bg-red-50/40 dark:bg-red-950/20' : ''">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex items-start gap-2.5">
                                        <span class="mt-0.5 flex h-6 w-6 flex-shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-extrabold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            {{ $iIdx + 1 }}
                                        </span>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                                            {{ $item->item_text }}
                                        </div>
                                    </div>

                                    <!-- Pilihan OK / NOT OK / N/A -->
                                    <div class="flex flex-shrink-0 items-center gap-1.5">
                                        <input type="hidden" name="results[{{ $item->id }}]" :value="states[{{ $item->id }}].result">

                                        <button type="button"
                                                @click="states[{{ $item->id }}].result = 'ok'"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-extrabold transition"
                                                :class="states[{{ $item->id }}].result === 'ok'
                                                    ? 'border-emerald-600 bg-emerald-600 text-white shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                                            OK
                                        </button>

                                        <button type="button"
                                                @click="states[{{ $item->id }}].result = 'not_ok'"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-extrabold transition"
                                                :class="states[{{ $item->id }}].result === 'not_ok'
                                                    ? 'border-red-600 bg-red-600 text-white shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-red-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                                            NOT OK
                                        </button>

                                        <button type="button"
                                                @click="states[{{ $item->id }}].result = 'na'"
                                                class="rounded-lg border px-3 py-1.5 text-xs font-extrabold transition"
                                                :class="states[{{ $item->id }}].result === 'na'
                                                    ? 'border-slate-600 bg-slate-600 text-white shadow-xs'
                                                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300'">
                                            N/A
                                        </button>
                                    </div>
                                </div>

                                <!-- Panel Wajib Temuan & Multi-Foto jika NOT OK -->
                                <div x-show="states[{{ $item->id }}].result === 'not_ok'"
                                     x-cloak
                                     x-transition
                                     class="rounded-xl border border-red-200 bg-white p-4 space-y-3 dark:border-red-900/70 dark:bg-slate-900">
                                    <div>
                                        <label class="block text-xs font-extrabold uppercase tracking-wider text-red-700 dark:text-red-400">
                                            Catatan Temuan (Wajib) <span class="text-red-600">*</span>
                                        </label>
                                        <textarea name="finding_notes[{{ $item->id }}]"
                                                  x-model="states[{{ $item->id }}].note"
                                                  :required="states[{{ $item->id }}].result === 'not_ok'"
                                                  rows="2"
                                                  placeholder="Jelaskan kondisi/tindakan tidak aman yang ditemukan..."
                                                  class="form-input-k3 mt-1 text-xs sm:text-sm"></textarea>
                                    </div>

                                    <div>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <label class="block text-xs font-extrabold uppercase tracking-wider text-red-700 dark:text-red-400">
                                                Foto Bukti Temuan (Wajib min. 1 foto, bisa &gt; 1) <span class="text-red-600">*</span>
                                            </label>
                                            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400"
                                                  x-text="`${totalPhotoCount({{ $item->id }})} foto dilampirkan`"></span>
                                        </div>

                                        <!-- Hidden input file untuk submit (disinkronkan dengan DataTransfer) -->
                                        <input type="file"
                                               id="gemba_photos_input_{{ $item->id }}"
                                               name="photos[{{ $item->id }}][]"
                                               multiple
                                               accept="image/*"
                                               class="hidden">

                                        <!-- Tombol Kamera & Pilih File -->
                                        <div class="mt-2 flex flex-wrap items-center gap-2">
                                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-red-700">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                </svg>
                                                <span>Ambil Foto (Kamera)</span>
                                                <input type="file"
                                                       accept="image/*"
                                                       capture="environment"
                                                       @change="addPhotos({{ $item->id }}, $event)"
                                                       class="hidden">
                                            </label>

                                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                                <span>Pilih File / Galeri (Multi)</span>
                                                <input type="file"
                                                       accept="image/*"
                                                       multiple
                                                       @change="addPhotos({{ $item->id }}, $event)"
                                                       class="hidden">
                                            </label>
                                        </div>

                                        <!-- Hidden inputs untuk existing_photos yang dipertahankan -->
                                        <template x-for="(ep, epIdx) in states[{{ $item->id }}].existingPhotos" :key="'ep-' + epIdx">
                                            <input type="hidden" name="existing_photos[{{ $item->id }}][]" :value="ep.path">
                                        </template>

                                        <!-- Grid Pratinjau Foto (Existing + Baru) -->
                                        <div x-show="totalPhotoCount({{ $item->id }}) > 0" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-5">
                                            <template x-for="(ep, epIdx) in states[{{ $item->id }}].existingPhotos" :key="'prev-ep-' + epIdx">
                                                <div class="relative overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                                    <img :src="ep.url"
                                                         @click="window.openK3Lightbox(ep.url, 'Foto Bukti Gemba')"
                                                         class="h-20 w-full cursor-zoom-in object-cover">
                                                    <button type="button"
                                                            @click="removeExistingPhoto({{ $item->id }}, epIdx)"
                                                            class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-xs font-bold text-white shadow">
                                                        &times;
                                                    </button>
                                                </div>
                                            </template>

                                            <template x-for="(np, npIdx) in states[{{ $item->id }}].newPreviews" :key="'prev-np-' + npIdx">
                                                <div class="relative overflow-hidden rounded-xl border border-emerald-300 dark:border-emerald-700">
                                                    <img :src="np.url"
                                                         @click="window.openK3Lightbox(np.url, np.name)"
                                                         class="h-20 w-full cursor-zoom-in object-cover">
                                                    <button type="button"
                                                            @click="removeNewPhoto({{ $item->id }}, npIdx)"
                                                            class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-600 text-xs font-bold text-white shadow">
                                                        &times;
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- PIC Lokasi (Wajib jika NOT OK, di posisi bawah setelah Foto) -->
                                    <div class="border-t border-red-100 pt-3 dark:border-red-900/50">
                                        <label class="block text-xs font-extrabold uppercase tracking-wider text-red-700 dark:text-red-400">
                                            PIC Lokasi (Wajib) <span class="text-red-600">*</span>
                                        </label>
                                        <select name="pic_user_ids[{{ $item->id }}]"
                                                x-model="states[{{ $item->id }}].picId"
                                                :required="states[{{ $item->id }}].result === 'not_ok'"
                                                class="form-input-k3 mt-1 text-xs sm:text-sm sm:max-w-md">
                                            <option value="">-- Pilih PIC Lokasi Penanggung Jawab --</option>
                                            @foreach($locationPics as $picUser)
                                                <option value="{{ $picUser->id }}">{{ $picUser->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach

            <!-- Catatan Umum & Tombol Simpan -->
            <div x-show="selectedTemplateId" x-cloak class="card-k3 p-5 space-y-4">
                <div>
                    <label for="gw_general_notes" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Catatan Umum Gemba Walk (Opsional)
                    </label>
                    <textarea id="gw_general_notes"
                              name="notes"
                              rows="2"
                              class="form-input-k3 mt-1">{{ old('notes', $gembaWalk->notes) }}</textarea>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between border-t border-slate-100 pt-4 dark:border-slate-800">
                    <a href="{{ route('gemba.index') }}" class="btn-secondary text-center">Batal</a>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit"
                                @click="actionStatus = 'draft'"
                                class="btn-secondary">
                            Simpan sebagai Draft
                        </button>
                        <button type="submit"
                                @click="actionStatus = 'pending'"
                                class="btn-primary">
                            Submit untuk Approval (Pending)
                        </button>
                    </div>
                </div>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
function gembaInspectApp(config) {
    // Simpan objek File per itemId di luar reactive Alpine agar tidak ter-proxy
    const fileBuckets = {};

    return {
        states: config.initialStates || {},
        selectedTemplateId: config.initialTemplateId || '',
        actionStatus: 'draft',

        totalPhotoCount(itemId) {
            const st = this.states[itemId];
            if (!st) return 0;
            return (st.existingPhotos?.length || 0) + (st.newPreviews?.length || 0);
        },

        async addPhotos(itemId, event) {
            const rawFiles = Array.from(event.target.files || []);
            if (!rawFiles.length) return;

            if (!fileBuckets[itemId]) {
                fileBuckets[itemId] = [];
            }

            for (const file of rawFiles) {
                let processed = file;
                if (typeof window.compressK3Image === 'function') {
                    try {
                        const res = await window.compressK3Image(file, 1200, 0.8);
                        if (res instanceof File) {
                            processed = res;
                        } else if (res && res.file instanceof File) {
                            processed = res.file;
                        } else if (res instanceof Blob) {
                            processed = new File([res], file.name || 'gemba-photo.jpg', { type: res.type || 'image/jpeg' });
                        }
                    } catch (e) {
                        processed = file;
                    }
                }
                if (!(processed instanceof File)) {
                    processed = file;
                }
                fileBuckets[itemId].push(processed);
                this.states[itemId].newPreviews.push({
                    name: processed.name || file.name || 'foto.jpg',
                    url: URL.createObjectURL(processed),
                });
            }

            this.syncFileInput(itemId);
            event.target.value = '';
        },

        removeExistingPhoto(itemId, idx) {
            this.states[itemId].existingPhotos.splice(idx, 1);
        },

        removeNewPhoto(itemId, idx) {
            const removed = this.states[itemId].newPreviews.splice(idx, 1);
            if (removed[0]?.url) {
                URL.revokeObjectURL(removed[0].url);
            }
            if (fileBuckets[itemId]) {
                fileBuckets[itemId].splice(idx, 1);
            }
            this.syncFileInput(itemId);
        },

        syncFileInput(itemId) {
            const input = document.getElementById(`gemba_photos_input_${itemId}`);
            if (!input) return;
            const dt = new DataTransfer();
            (fileBuckets[itemId] || []).forEach(f => dt.items.add(f));
            input.files = dt.files;
        },
    };
}
</script>
@endpush
@endsection
