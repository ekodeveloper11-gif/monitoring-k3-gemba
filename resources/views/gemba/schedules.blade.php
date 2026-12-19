@extends('layouts.app')

@section('title', 'Jadwal Gemba Walk')

@section('content')
<div x-data="{
        generateOpen: false,
        manualOpen: false,
        isEdit: false,
        formAction: '{{ route('gemba.schedules.store') }}',
        form: {
            auditor_id: '',
            gemba_location_id: '',
            category: 'k3',
            inspection_template_id: ''
        },
        openCreate() {
            this.isEdit = false;
            this.formAction = '{{ route('gemba.schedules.store') }}';
            this.form = { auditor_id: '', gemba_location_id: '', category: 'k3', inspection_template_id: '' };
            this.manualOpen = true;
        },
        openEdit(sc) {
            this.isEdit = true;
            this.formAction = '{{ url('/gemba-walk/schedules') }}/' + sc.id;
            this.form = {
                auditor_id: String(sc.auditor_id),
                gemba_location_id: String(sc.gemba_location_id),
                category: sc.category || 'k3',
                inspection_template_id: sc.inspection_template_id ? String(sc.inspection_template_id) : ''
            };
            this.manualOpen = true;
        }
     }"
     @keydown.escape.window="generateOpen = false; manualOpen = false"
     class="space-y-6">

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="inline-flex items-center rounded-md bg-blue-100 px-2 py-0.5 text-xs font-bold text-blue-800 dark:bg-blue-900/50 dark:text-blue-300">
                Jadwal Terstruktur • {{ $months[$selectedMonth] ?? $selectedMonth }} {{ $selectedYear }}
            </span>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
                Jadwal Gemba Walk
            </h1>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Rotasi bulanan terstruktur untuk seluruh auditor ke semua gedung aktif.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('gemba.schedules.export.pdf', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
               class="btn-secondary text-xs sm:text-sm">
                Ekspor PDF
            </a>
            <a href="{{ route('gemba.schedules.export.excel', ['year' => $selectedYear, 'month' => $selectedMonth]) }}"
               class="btn-secondary text-xs sm:text-sm">
                Ekspor Excel
            </a>
            @if(auth()->user()->isAdmin())
                <button type="button" @click="openCreate()" class="btn-secondary text-xs sm:text-sm">
                    + Tambah Manual
                </button>
                <button type="button" @click="generateOpen = true" class="btn-primary text-xs sm:text-sm">
                    Generate Jadwal Otomatis
                </button>
            @endif
        </div>
    </div>

    {{-- Validation Errors --}}
    @if($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-300">
            <div class="font-bold mb-1">Penugasan ditolak oleh sistem:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Jadwal</div>
            <div class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white">{{ $kpi['total'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-emerald-200 dark:border-emerald-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Sudah Gemba</div>
            <div class="mt-1.5 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $kpi['completed'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-amber-200 dark:border-amber-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Belum Gemba</div>
            <div class="mt-1.5 text-2xl font-extrabold text-amber-600 dark:text-amber-400">{{ $kpi['pending'] }}</div>
        </div>
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-blue-200 dark:border-blue-900/50 p-4 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">% Realisasi</div>
            <div class="mt-1.5 text-2xl font-extrabold text-blue-600 dark:text-blue-400">{{ $kpi['percent'] }}%</div>
        </div>
    </div>

    {{-- Distribusi per Gedung --}}
    @if($locations->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="font-semibold text-slate-500 dark:text-slate-400">Distribusi Gedung:</span>
            @foreach($locations as $loc)
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 font-medium">
                    {{ $loc->name }}: <strong class="text-blue-600 dark:text-blue-400">{{ $locationCounts[$loc->id] ?? 0 }}</strong>
                </span>
            @endforeach
        </div>
    @endif

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('gemba.schedules.index') }}"
          class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 shadow-sm">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
            <select name="year" class="form-input-k3">
                @foreach($years as $yr)
                    <option value="{{ $yr }}" @selected($selectedYear == $yr)>{{ $yr }}</option>
                @endforeach
            </select>
            <select name="month" class="form-input-k3">
                @foreach($months as $mNum => $mLabel)
                    <option value="{{ $mNum }}" @selected($selectedMonth == $mNum)>{{ $mLabel }}</option>
                @endforeach
            </select>
            <select name="category" class="form-input-k3">
                <option value="">Semua Jenis</option>
                @foreach($categories as $k => $v)
                    <option value="{{ $k }}" @selected(request('category') === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <select name="gemba_location_id" class="form-input-k3">
                <option value="">Semua Gedung</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}" @selected((string) request('gemba_location_id') === (string) $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
            <select name="status" class="form-input-k3">
                <option value="">Semua Status</option>
                @foreach($statuses as $k => $v)
                    <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
                @endforeach
            </select>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari auditor..." class="form-input-k3">
            <button type="submit" class="btn-primary justify-center">Tampilkan</button>
        </div>
    </form>

    {{-- Matriks Tabel Jadwal Gemba --}}
    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
        <div class="overflow-auto max-h-[68vh]">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs sm:text-sm">
                <thead class="sticky top-0 z-20 bg-slate-50 dark:bg-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 shadow-xs">
                    <tr>
                        <th class="px-3 py-3 text-center">No</th>
                        <th class="px-3 py-3 text-left">Auditor</th>
                        <th class="px-3 py-3 text-left">Jenis</th>
                        <th class="px-3 py-3 text-left">Kriteria Pemeriksaan</th>
                        @foreach($locations as $loc)
                            <th class="px-2.5 py-3 text-center whitespace-nowrap">{{ $loc->name }}</th>
                        @endforeach
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($schedules as $i => $sc)
                        @php
                            $picLocIds = $sc->auditor?->picLocations?->pluck('id')->all() ?? [];
                            $homeLocId = $sc->auditor?->home_gemba_location_id;
                            $catBadge = match($sc->category) {
                                'quality' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                'energi' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300',
                                default => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300',
                            };
                            $canStart = auth()->user()->isAdmin() || (int) $sc->auditor_id === (int) auth()->id();
                        @endphp
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-3 py-3 text-center text-slate-500">{{ $i + 1 }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $sc->auditor?->name ?? '-' }}</div>
                                @if($sc->auditor?->homeLocation)
                                    <div class="text-[11px] text-slate-400">Asal: {{ $sc->auditor->homeLocation->name }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                <span class="inline-flex px-2 py-0.5 rounded text-[11px] font-bold {{ $catBadge }}">
                                    {{ $sc->category_label }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-slate-700 dark:text-slate-300 max-w-[200px]">
                                {{ $sc->template?->title ?? '-' }}
                            </td>
                            @foreach($locations as $loc)
                                @php
                                    $isAssigned = (int) $sc->gemba_location_id === (int) $loc->id;
                                @endphp
                                <td class="px-2 py-3 text-center">
                                    @if($isAssigned)
                                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-emerald-600 text-white font-bold text-xs">✓</span>
                                    @else
                                        <span class="text-slate-300 dark:text-slate-700">·</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                @if($sc->status === \App\Models\GembaSchedule::STATUS_COMPLETED)
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                        Sudah
                                    </span>
                                @else
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                                        Belum
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($sc->gembaWalk)
                                        <a href="{{ route('gemba.show', $sc->gembaWalk) }}"
                                           class="px-2.5 py-1 rounded-lg border border-emerald-300 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs font-semibold hover:bg-emerald-50 dark:hover:bg-emerald-950/40">
                                            {{ $sc->gembaWalk->document_number }}
                                        </a>
                                    @elseif($canStart)
                                        <form method="POST" action="{{ route('gemba.schedules.start', $sc) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition">
                                                Mulai Gemba →
                                            </button>
                                        </form>
                                    @endif

                                    @if(auth()->user()->isAdmin())
                                        <button type="button"
                                                @click="openEdit(@js([
                                                    'id' => $sc->id,
                                                    'auditor_id' => $sc->auditor_id,
                                                    'gemba_location_id' => $sc->gemba_location_id,
                                                    'category' => $sc->category,
                                                    'inspection_template_id' => $sc->inspection_template_id,
                                                ]))"
                                                class="px-2 py-1 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-medium text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('gemba.schedules.destroy', $sc) }}"
                                              onsubmit="return confirm('Hapus jadwal ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-lg border border-red-200 dark:border-red-900 text-xs font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $locations->count() }}" class="px-6 py-10 text-center text-slate-500 dark:text-slate-400">
                                Belum ada jadwal Gemba untuk <strong>{{ $months[$selectedMonth] ?? $selectedMonth }} {{ $selectedYear }}</strong>.
                                @if(auth()->user()->isAdmin())
                                    Klik <strong>Generate Jadwal Otomatis</strong> untuk membuat rotasi bulanan.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Modal Generate Jadwal Otomatis (Admin) --}}
    @if(auth()->user()->isAdmin())
        <div x-show="generateOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.away="generateOpen = false" class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Generate Jadwal Gemba Otomatis</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Sistem akan merotasi seluruh auditor aktif secara seimbang ke semua gedung aktif.
                </p>

                <form method="POST" action="{{ route('gemba.schedules.generate') }}" class="mt-4 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Tahun</label>
                            <select name="year" class="form-input-k3">
                                @foreach($years as $yr)
                                    <option value="{{ $yr }}" @selected($selectedYear == $yr)>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Bulan</label>
                            <select name="month" class="form-input-k3">
                                @foreach($months as $mNum => $mLabel)
                                    <option value="{{ $mNum }}" @selected($selectedMonth == $mNum)>{{ $mLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="overwrite" value="1" class="rounded border-slate-300 text-blue-600">
                        <span>Timpa jadwal bulan ini yang masih berstatus <strong>Belum Gemba</strong></span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="generateOpen = false" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Generate Sekarang</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Tambah / Edit Manual --}}
        <div x-show="manualOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
            <div @click.away="manualOpen = false" class="w-full max-w-md rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 shadow-2xl">
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white" x-text="isEdit ? 'Edit Jadwal Gemba' : 'Tambah Jadwal Gemba Manual'"></h2>

                <form method="POST" :action="formAction" class="mt-4 space-y-4">
                    @csrf
                    <template x-if="isEdit"><input type="hidden" name="_method" value="PUT"></template>
                    <input type="hidden" name="year" value="{{ $selectedYear }}">
                    <input type="hidden" name="month" value="{{ $selectedMonth }}">

                    <div x-show="!isEdit">
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Auditor *</label>
                        <select name="auditor_id" x-model="form.auditor_id" :required="!isEdit" class="form-input-k3">
                            <option value="">-- Pilih Auditor --</option>
                            @foreach($auditors as $aud)
                                <option value="{{ $aud->id }}">{{ $aud->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Gedung Target *</label>
                        <select name="gemba_location_id" x-model="form.gemba_location_id" required class="form-input-k3">
                            <option value="">-- Pilih Gedung --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Jenis Gemba *</label>
                        <select name="category" x-model="form.category" required class="form-input-k3">
                            @foreach($categories as $k => $v)
                                <option value="{{ $k }}">{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-300 mb-1">Kriteria Pemeriksaan</label>
                        <select name="inspection_template_id" x-model="form.inspection_template_id" class="form-input-k3">
                            <option value="">-- Opsional --</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}">[{{ strtoupper($tpl->category) }}] {{ $tpl->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                        <button type="button" @click="manualOpen = false" class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
