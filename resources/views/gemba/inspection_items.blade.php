@extends('layouts.app')

@section('title', 'Master Item Pemeriksaan — Gemba Walk K3')

@section('content')
<div x-data="{
        modalOpen: false,
        isEdit: false,
        formAction: '{{ route('gemba.inspection-items.store') }}',
        form: { category: 'k3', title: '', description: '', is_active: true, items: [''] },
        openCreate() {
            this.isEdit = false;
            this.formAction = '{{ route('gemba.inspection-items.store') }}';
            this.form = { category: 'k3', title: '', description: '', is_active: true, items: [''] };
            this.modalOpen = true;
        },
        openEdit(tpl) {
            this.isEdit = true;
            this.formAction = '{{ url('/master/inspection-items') }}/' + tpl.id;
            this.form = {
                category: tpl.category || 'k3',
                title: tpl.title || '',
                description: tpl.description || '',
                is_active: !!tpl.is_active,
                items: (tpl.items && tpl.items.length > 0) ? [...tpl.items] : ['']
            };
            this.modalOpen = true;
        },
        addItemRow() {
            this.form.items.push('');
        },
        removeItemRow(idx) {
            if (this.form.items.length > 1) {
                this.form.items.splice(idx, 1);
            } else {
                this.form.items[0] = '';
            }
        }
    }"
    @keydown.escape.window="modalOpen = false"
    class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex items-center rounded-md bg-beva-100 px-2 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                Pengaturan • Gemba Walk K3
            </span>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Master Item Pemeriksaan
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Kelola judul, deskripsi, dan daftar poin item pemeriksaan yang digunakan saat Gemba Walk K3.
            </p>
        </div>

        <button type="button" @click="openCreate()" class="btn-primary">
            + Tambah Item Pemeriksaan
        </button>
    </div>

    <!-- Filter -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('gemba.inspection-items') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Cari judul, deskripsi, atau poin pemeriksaan..."
                   class="form-input-k3 sm:max-w-sm">
            <select name="category" class="form-input-k3 sm:max-w-[190px]">
                <option value="">Semua Jenis Gemba</option>
                @foreach($categories as $catKey => $catLabel)
                    <option value="{{ $catKey }}" @selected(request('category') === $catKey)>{{ $catLabel }}</option>
                @endforeach
            </select>
            <select name="status" class="form-input-k3 sm:max-w-[180px]">
                <option value="">Semua Status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="btn-primary">Cari</button>
            <a href="{{ route('gemba.inspection-items') }}" class="btn-secondary">Reset</a>
        </form>
    </div>

    <!-- Daftar Kartu Master Item Pemeriksaan -->
    @if($templates->isEmpty())
        <div class="card-k3 px-6 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
            Belum ada data Master Item Pemeriksaan. Klik <strong>+ Tambah Item Pemeriksaan</strong> untuk membuat kelompok checklist pertama.
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach($templates as $tpl)
                <div class="card-k3 flex flex-col justify-between p-5">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-base font-extrabold text-slate-900 dark:text-white">{{ $tpl->title }}</h2>
                                    @php
                                        $tplCatBadge = match($tpl->category ?? 'k3') {
                                            'quality' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300',
                                            'energi' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/50 dark:text-amber-300',
                                            default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tplCatBadge }}">{{ $tpl->category_label }}</span>
                                    @if($tpl->is_active)
                                        <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">Aktif</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
                                    @endif
                                </div>
                                @if($tpl->description)
                                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $tpl->description }}</p>
                                @endif
                            </div>
                            <span class="flex-shrink-0 rounded-lg bg-beva-50 px-2.5 py-1 text-xs font-extrabold text-beva-700 dark:bg-beva-900/50 dark:text-beva-200">
                                {{ $tpl->items->count() }} item
                            </span>
                        </div>

                        <!-- Daftar Poin Pemeriksaan -->
                        <ol class="mt-4 space-y-1.5 rounded-xl border border-slate-100 bg-slate-50/70 p-3 text-xs text-slate-700 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-200">
                            @foreach($tpl->items as $idx => $item)
                                <li class="flex items-start gap-2">
                                    <span class="mt-0.5 flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-full bg-beva-100 text-[10px] font-extrabold text-beva-800 dark:bg-beva-900/60 dark:text-beva-200">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span>{{ $item->item_text }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <!-- Aksi -->
                    <div class="mt-4 flex flex-wrap items-center justify-end gap-1.5 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <button type="button"
                                @click="openEdit(@js([
                                    'id' => $tpl->id,
                                    'category' => $tpl->category ?? 'k3',
                                    'title' => $tpl->title,
                                    'description' => $tpl->description,
                                    'is_active' => $tpl->is_active,
                                    'items' => $tpl->items->pluck('item_text')->values()->all(),
                                ]))"
                                class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            Edit
                        </button>

                        <form method="POST" action="{{ route('gemba.inspection-items.toggle-status', $tpl) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300">
                                {{ $tpl->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>

                        <form method="POST"
                              action="{{ route('gemba.inspection-items.destroy', $tpl) }}"
                              onsubmit="return confirm('Hapus Master Item Pemeriksaan {{ addslashes($tpl->title) }} beserta seluruh poinnya?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        @if($templates->hasPages())
            <div>{{ $templates->links() }}</div>
        @endif
    @endif

    <!-- Modal Tambah / Edit Master Item Pemeriksaan -->
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.away="modalOpen = false"
             class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl dark:border dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white" x-text="isEdit ? 'Edit Master Item Pemeriksaan' : 'Tambah Master Item Pemeriksaan'"></h2>
                <button type="button" @click="modalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>

            <form method="POST" :action="formAction" class="mt-4 space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label for="tpl_category" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Jenis Gemba <span class="text-red-500">*</span>
                    </label>
                    <select id="tpl_category" name="category" x-model="form.category" required class="form-input-k3 mt-1">
                        @foreach($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tpl_title" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Judul Pemeriksaan <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="tpl_title"
                           name="title"
                           x-model="form.title"
                           required
                           maxlength="180"
                           placeholder="Contoh: Keselamatan Kerja & Penggunaan APD"
                           class="form-input-k3 mt-1">
                </div>

                <div>
                    <label for="tpl_desc" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Deskripsi
                    </label>
                    <textarea id="tpl_desc"
                              name="description"
                              x-model="form.description"
                              rows="2"
                              maxlength="1000"
                              placeholder="Deskripsi singkat cakupan checklist pemeriksaan ini..."
                              class="form-input-k3 mt-1"></textarea>
                </div>

                <!-- Dynamic Repeater: Item Pemeriksaan (bisa beberapa data) -->
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-800/50">
                    <div class="flex items-center justify-between gap-2">
                        <label class="text-xs font-extrabold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                            Item Pemeriksaan <span class="text-red-500">*</span>
                            <span class="ml-1 font-normal text-slate-400" x-text="`(${form.items.length} item)`"></span>
                        </label>
                        <button type="button"
                                @click="addItemRow()"
                                class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-bold text-white shadow-xs hover:bg-emerald-700">
                            + Tambah Item
                        </button>
                    </div>

                    <div class="mt-3 space-y-2">
                        <template x-for="(itemVal, idx) in form.items" :key="idx">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-lg bg-slate-200 text-xs font-extrabold text-slate-700 dark:bg-slate-700 dark:text-slate-200"
                                      x-text="idx + 1"></span>
                                <input type="text"
                                       name="items[]"
                                       x-model="form.items[idx]"
                                       required
                                       maxlength="255"
                                       placeholder="Tulis poin pemeriksaan..."
                                       class="form-input-k3 flex-1 text-xs sm:text-sm">
                                <button type="button"
                                        @click="removeItemRow(idx)"
                                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-400"
                                        title="Hapus baris item">
                                    &times;
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           x-model="form.is_active"
                           class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Aktif digunakan pada Gemba Walk</span>
                </label>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="button" @click="modalOpen = false" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Item Pemeriksaan'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
