@extends('layouts.app')

@section('title', 'Edit Departemen')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="{{ route('departments.index') }}" class="text-xs font-bold text-beva-600 hover:underline">&larr; Kembali ke Master Departemen</a>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Edit Departemen: {{ $department->code }}</h1>
    </div>

    <div class="card-k3 p-6">
        <form method="POST" action="{{ route('departments.update', $department) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="code" class="block text-sm font-semibold text-slate-700">Kode Departemen *</label>
                    <input id="code" name="code" type="text" value="{{ old('code', $department->code) }}" required maxlength="15" class="form-input-k3 mt-1 uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nama Departemen *</label>
                    <input id="name" name="name" type="text" value="{{ old('name', $department->name) }}" required maxlength="120" class="form-input-k3 mt-1">
                </div>
            </div>

            <div>
                <label for="description" class="block text-sm font-semibold text-slate-700">Deskripsi</label>
                <textarea id="description" name="description" rows="3" class="form-input-k3 mt-1">{{ old('description', $department->description) }}</textarea>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2.5 dark:border-slate-700 dark:bg-slate-800/50">
                <div class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300">Status &amp; Visibilitas Modul</div>
                <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active)) class="rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    <span>Departemen Aktif</span>
                </label>
                <label class="flex items-start gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                    <input type="checkbox" name="show_in_gemba" value="1" @checked(old('show_in_gemba', $department->show_in_gemba)) class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <strong>Tampil di Gemba Walk K3</strong>
                        <span class="block text-xs font-normal text-slate-500">Muncul di pilihan departemen Gemba Walk &amp; Tindakan Korektif.</span>
                    </span>
                </label>
                <label class="flex items-start gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                    <input type="checkbox" name="show_in_calendar" value="1" @checked(old('show_in_calendar', $department->show_in_calendar)) class="mt-1 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    <span>
                        <strong>Tampil di Kalender K3 &amp; Mode TV</strong>
                        <span class="block text-xs font-normal text-slate-500">Centang hanya jika departemen ini termasuk target monitoring harian Kalender K3.</span>
                    </span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('departments.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection
