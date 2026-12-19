@extends('layouts.app')

@section('title', 'Master Lokasi — Gemba Walk K3')

@section('content')
<div x-data="{
        modalOpen: false,
        isEdit: false,
        formAction: '{{ route('gemba.locations.store') }}',
        form: { name: '', description: '', is_active: true, pic_ids: [] },
        openCreate() {
            this.isEdit = false;
            this.formAction = '{{ route('gemba.locations.store') }}';
            this.form = { name: '', description: '', is_active: true, pic_ids: [] };
            this.modalOpen = true;
        },
        openEdit(item) {
            this.isEdit = true;
            this.formAction = '{{ url('/master/locations') }}/' + item.id;
            this.form = {
                name: item.name || '',
                description: item.description || '',
                is_active: !!item.is_active,
                pic_ids: (item.pic_ids || []).map(id => String(id))
            };
            this.modalOpen = true;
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
                Master Lokasi
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Kelola daftar nama lokasi dan keterangan area/zona inspeksi untuk Gemba Walk K3.
            </p>
        </div>

        <button type="button" @click="openCreate()" class="btn-primary">
            + Tambah Lokasi
        </button>
    </div>

    <!-- Filter -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('gemba.locations') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text"
                   name="search"
                   value="{{ request('search') }}"
                   placeholder="Cari nama lokasi atau keterangan..."
                   class="form-input-k3 sm:max-w-xs">
            <select name="status" class="form-input-k3 sm:max-w-[180px]">
                <option value="">Semua Status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="btn-primary">Cari</button>
            <a href="{{ route('gemba.locations') }}" class="btn-secondary">Reset</a>
        </form>
    </div>

    <!-- Table -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5 w-12 text-center">No</th>
                        <th class="px-4 py-3.5">Nama Lokasi</th>
                        <th class="px-4 py-3.5">PIC Lokasi</th>
                        <th class="px-4 py-3.5">Keterangan</th>
                        <th class="px-4 py-3.5 text-center w-28">Status</th>
                        <th class="px-4 py-3.5 text-right w-56">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($locations as $idx => $loc)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3.5 text-center text-xs font-bold text-slate-500 dark:text-slate-400">
                                {{ $locations->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                {{ $loc->name }}
                            </td>
                            <td class="px-4 py-3.5">
                                @if($loc->pics->isEmpty())
                                    <span class="text-xs text-slate-400">-</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($loc->pics as $picUser)
                                            <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 text-[11px] font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                                                {{ $picUser->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="max-w-md px-4 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                {{ $loc->description ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                @if($loc->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-bold text-slate-600 dark:bg-slate-800 dark:text-slate-400">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="openEdit(@js(['id' => $loc->id, 'name' => $loc->name, 'description' => $loc->description, 'is_active' => $loc->is_active, 'pic_ids' => $loc->pics->pluck('id')->values()->all()]))"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                                        Edit
                                    </button>

                                    <form method="POST" action="{{ route('gemba.locations.toggle-status', $loc) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-300">
                                            {{ $loc->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>

                                    <form method="POST"
                                          action="{{ route('gemba.locations.destroy', $loc) }}"
                                          onsubmit="return confirm('Hapus lokasi {{ addslashes($loc->name) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100 dark:border-red-900 dark:bg-red-950/50 dark:text-red-300">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada data Master Lokasi. Klik <strong>+ Tambah Lokasi</strong> untuk mulai menambahkan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($locations->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-800">{{ $locations->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah / Edit Lokasi -->
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
        <div @click.away="modalOpen = false"
             class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:border dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white" x-text="isEdit ? 'Edit Master Lokasi' : 'Tambah Master Lokasi'"></h2>
                <button type="button" @click="modalOpen = false" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800">&times;</button>
            </div>

            <form method="POST" :action="formAction" class="mt-4 space-y-4">
                @csrf
                <template x-if="isEdit">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label for="loc_name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Nama Lokasi <span class="text-red-500">*</span>
                    </label>
                    <input type="text"
                           id="loc_name"
                           name="name"
                           x-model="form.name"
                           required
                           maxlength="150"
                           placeholder="Contoh: Gedung A — Line Produksi WM"
                           class="form-input-k3 mt-1">
                </div>

                <div>
                    <label for="loc_description" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Keterangan
                    </label>
                    <textarea id="loc_description"
                              name="description"
                              x-model="form.description"
                              rows="2"
                              maxlength="1000"
                              placeholder="Keterangan tambahan mengenai area, batas zona, atau risiko utama lokasi ini..."
                              class="form-input-k3 mt-1"></textarea>
                </div>

                <!-- Pilihan Multi-PIC (Bisa lebih dari 1 user) -->
                <div>
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                            PIC Lokasi <span class="font-normal normal-case text-slate-400">(bisa pilih lebih dari 1 user)</span>
                        </label>
                        <span class="text-[11px] font-bold text-beva-700 dark:text-beva-300" x-text="`${form.pic_ids.length} dipilih`"></span>
                    </div>
                    <div class="mt-1.5 max-h-44 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 space-y-1.5 dark:border-slate-700 dark:bg-slate-800/50">
                        @foreach($users as $u)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-xs shadow-2xs transition hover:bg-beva-50/50 dark:bg-slate-900 dark:hover:bg-slate-800">
                                <input type="checkbox"
                                       name="pic_ids[]"
                                       value="{{ $u->id }}"
                                       x-model="form.pic_ids"
                                       class="h-4 w-4 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ $u->name }}</span>
                                <span class="ml-auto text-[10px] font-semibold text-slate-400">{{ $u->role_label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 dark:text-slate-300">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           x-model="form.is_active"
                           class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Lokasi Aktif</span>
                </label>

                <div class="flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <button type="button" @click="modalOpen = false" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan Lokasi'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
