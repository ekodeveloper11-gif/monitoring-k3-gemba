@extends('layouts.app')

@section('title', 'Input Man-Hours Bulanan')

@section('content')
@php
    $isEdit = $editingRecord !== null;
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                    Admin / MR &amp; HR
                </span>
                <span class="inline-flex rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                    ISO 45001 KPI Base
                </span>
            </div>
            <h1 class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white">
                Input Man-Hours &amp; Tenaga Kerja Bulanan
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Data jumlah karyawan dan total jam kerja (normal + lembur) digunakan untuk perhitungan otomatis <strong>LTIFR, SR, TRIFR, IR (%), dan Safe Man-Hours</strong>.
            </p>
        </div>
        <a href="{{ route('analytics.index', ['year' => $selectedYear]) }}" class="btn-secondary text-xs sm:text-sm">
            Lihat Grafik &amp; Statistik K3 &rarr;
        </a>
    </div>

    <!-- Form Tambah / Edit Man-Hours -->
    <div class="card-k3 p-5" x-data="{
            employees: '{{ old('total_employees', $editingRecord?->total_employees ?? '') }}',
            manHours: '{{ old('total_man_hours', $editingRecord?->total_man_hours !== null ? (float) $editingRecord->total_man_hours : '') }}',
            estimateHours() {
                const emp = parseInt(this.employees || 0, 10);
                if (emp > 0) {
                    this.manHours = String(emp * 173);
                }
            }
        }">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-sm font-extrabold uppercase tracking-wider text-beva-700 dark:text-beva-300">
                {{ $isEdit ? 'Edit Data Man-Hours (' . $editingRecord->month_name . ' ' . $editingRecord->year . ')' : 'Tambah Data Man-Hours Bulanan' }}
            </h2>
            @if($isEdit)
                <a href="{{ route('man-hours.index', ['year' => $selectedYear]) }}" class="text-xs font-bold text-slate-500 hover:underline dark:text-slate-400">
                    Batal Edit
                </a>
            @endif
        </div>

        <form method="POST"
              action="{{ $isEdit ? route('man-hours.update', $editingRecord) : route('man-hours.store') }}"
              class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            @csrf
            @if($isEdit)
                @method('PUT')
            @endif

            <div>
                <label for="mh_year" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Tahun</label>
                <select id="mh_year" name="year" required class="form-input-k3 mt-1">
                    @foreach($years as $yOpt)
                        <option value="{{ $yOpt }}" @selected(old('year', $editingRecord?->year ?? $selectedYear) == $yOpt)>{{ $yOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="mh_month" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Bulan</label>
                <select id="mh_month" name="month" required class="form-input-k3 mt-1">
                    @foreach($months as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected(old('month', $editingRecord?->month ?? now()->month) == $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="mh_dept" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Cakupan Departemen</label>
                <select id="mh_dept" name="department_id" class="form-input-k3 mt-1">
                    <option value="">Total Perusahaan (Semua Departemen)</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" @selected(old('department_id', $editingRecord?->department_id) == $dept->id)>
                            {{ $dept->code }} — {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="mh_employees" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Rata-rata Karyawan</label>
                <input id="mh_employees" name="total_employees" type="number" min="0" required
                       x-model="employees"
                       placeholder="Contoh: 250"
                       class="form-input-k3 mt-1">
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="mh_hours" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Total Man-Hours</label>
                    <button type="button" @click="estimateHours()" class="text-[10px] font-bold text-beva-600 hover:underline dark:text-beva-300" title="Estimasi standar 173 jam/bulan per karyawan">
                        ×173 jam
                    </button>
                </div>
                <input id="mh_hours" name="total_man_hours" type="number" step="0.01" min="0" required
                       x-model="manHours"
                       placeholder="Contoh: 43250"
                       class="form-input-k3 mt-1">
            </div>

            <div class="sm:col-span-2 lg:col-span-4">
                <label for="mh_notes" class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Catatan (Opsional)</label>
                <input id="mh_notes" name="notes" type="text"
                       value="{{ old('notes', $editingRecord?->notes) }}"
                       placeholder="Contoh: Termasuk lembur shift produksi & maintenance akhir tahun"
                       class="form-input-k3 mt-1">
            </div>

            <div class="sm:col-span-2 lg:col-span-2 flex justify-end">
                <button type="submit" class="btn-primary w-full">
                    {{ $isEdit ? 'Simpan Perubahan' : '+ Simpan Man-Hours' }}
                </button>
            </div>
        </form>
    </div>

    <!-- Filter & Summary Strip -->
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="card-k3 p-4 lg:col-span-6">
            <form method="GET" action="{{ route('man-hours.index') }}" class="flex flex-wrap items-end gap-3">
                <div class="w-28">
                    <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Tahun</label>
                    <select name="year" onchange="this.form.submit()" class="form-input-k3 mt-1">
                        @foreach($years as $yOpt)
                            <option value="{{ $yOpt }}" @selected($selectedYear == $yOpt)>{{ $yOpt }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-[200px] flex-1">
                    <label class="block text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Cakupan</label>
                    <select name="department_id" onchange="this.form.submit()" class="form-input-k3 mt-1">
                        <option value="">Semua Data</option>
                        <option value="company" @selected(request('department_id') === 'company')>Total Perusahaan Saja</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->code }} — {{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <a href="{{ route('man-hours.index') }}" class="btn-secondary text-xs">Reset</a>
            </form>
        </div>

        <div class="card-k3 flex items-center justify-between border-l-4 border-l-emerald-500 p-4 lg:col-span-3">
            <div>
                <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Akumulasi Man-Hours ({{ $selectedYear }})</div>
                <div class="mt-1 text-2xl font-extrabold text-emerald-600 dark:text-emerald-400">
                    {{ number_format($totalHoursYear, 0, ',', '.') }}
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">jam</span>
        </div>

        <div class="card-k3 flex items-center justify-between border-l-4 border-l-beva-600 p-4 lg:col-span-3">
            <div>
                <div class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">Rata-rata Karyawan</div>
                <div class="mt-1 text-2xl font-extrabold text-beva-700 dark:text-beva-300">
                    {{ number_format($avgEmployeesYear, 0, ',', '.') }}
                </div>
            </div>
            <span class="text-xs font-bold text-slate-400">orang</span>
        </div>
    </div>

    <!-- Tabel Data Man-Hours -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Periode</th>
                        <th class="px-4 py-3.5">Cakupan Departemen</th>
                        <th class="px-4 py-3.5 text-right">Rata-rata Karyawan</th>
                        <th class="px-4 py-3.5 text-right">Total Man-Hours</th>
                        <th class="px-4 py-3.5">Catatan</th>
                        <th class="px-4 py-3.5">Diinput Oleh</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($records as $row)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-4 py-3.5 font-bold text-slate-900 dark:text-white">
                                {{ $row->month_name }} {{ $row->year }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                @if($row->department)
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-extrabold text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $row->department->code }}</span>
                                    <span class="ml-1 text-xs text-slate-600 dark:text-slate-400">{{ $row->department->name }}</span>
                                @else
                                    <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 text-xs font-extrabold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                                        Total Perusahaan (Semua Dept)
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono font-semibold text-slate-800 dark:text-slate-200">
                                {{ number_format($row->total_employees, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right font-mono font-extrabold text-emerald-700 dark:text-emerald-400">
                                {{ number_format((float) $row->total_man_hours, 2, ',', '.') }}
                            </td>
                            <td class="max-w-xs truncate px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ $row->notes ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ $row->creator?->name ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('man-hours.index', ['year' => $selectedYear, 'edit' => $row->id]) }}"
                                       class="rounded-lg border border-beva-200 bg-beva-50 px-2.5 py-1 text-xs font-bold text-beva-700 hover:bg-beva-100 dark:border-beva-800 dark:bg-beva-950/40 dark:text-beva-200">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('man-hours.destroy', $row) }}"
                                          onsubmit="return confirm('Hapus data Man-Hours {{ $row->month_name }} {{ $row->year }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-red-600 hover:bg-red-50 dark:border-slate-700 dark:bg-slate-800 dark:text-red-400 dark:hover:bg-red-950/40">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500 dark:text-slate-400">
                                Belum ada data Man-Hours untuk tahun {{ $selectedYear }}. Silakan isi melalui form di atas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="border-t border-slate-100 px-4 py-3 dark:border-slate-800">
                {{ $records->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
