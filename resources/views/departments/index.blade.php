@extends('layouts.app')

@section('title', 'Master Departemen')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Master Departemen</h1>
            <p class="mt-1 text-sm text-slate-500">Daftar resmi kode &amp; nama departemen PT. Bevananda Mustika.</p>
        </div>
        <a href="{{ route('departments.create') }}" class="btn-primary">
            + Tambah Departemen
        </a>
    </div>

    <!-- Filter -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('departments.index') }}" class="flex flex-col gap-3 sm:flex-row">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari kode atau nama departemen..." class="form-input-k3 sm:max-w-xs">
            <select name="status" class="form-input-k3 sm:max-w-[180px]">
                <option value="">Semua Status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
            <button type="submit" class="btn-primary">Cari</button>
            <a href="{{ route('departments.index') }}" class="btn-secondary">Reset</a>
        </form>
    </div>

    <!-- Table -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Kode</th>
                        <th class="px-4 py-3.5">Nama Departemen</th>
                        <th class="px-4 py-3.5">Deskripsi</th>
                        <th class="px-4 py-3.5 text-center">User</th>
                        <th class="px-4 py-3.5 text-center">Catatan K3</th>
                        <th class="px-4 py-3.5 text-center">Modul Aktif</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($departments as $dept)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-lg bg-beva-100 px-2.5 py-1 text-xs font-extrabold text-beva-800">{{ $dept->code }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-bold text-slate-900">{{ $dept->name }}</td>
                            <td class="max-w-xs px-4 py-3.5 text-xs text-slate-500">{{ $dept->description ?: '-' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center font-semibold text-slate-700">{{ $dept->users_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center font-semibold text-slate-700">{{ $dept->safety_records_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                    @if($dept->show_in_calendar)
                                        <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 text-[10px] font-bold text-beva-800">Kalender K3</span>
                                    @endif
                                    @if($dept->show_in_gemba)
                                        <span class="inline-flex rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800">Gemba Walk</span>
                                    @endif
                                    @if(!$dept->show_in_calendar && !$dept->show_in_gemba)
                                        <span class="text-[11px] text-slate-400">-</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                @if($dept->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-bold text-slate-600">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('departments.edit', $dept) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>
                                    <form method="POST" action="{{ route('departments.toggle-status', $dept) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 hover:bg-amber-100">
                                            {{ $dept->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('departments.destroy', $dept) }}" onsubmit="return confirm('Hapus permanen departemen {{ addslashes($dept->code) }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-600 hover:bg-red-100">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">Data departemen tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($departments->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $departments->links() }}</div>
        @endif
    </div>
</div>
@endsection
