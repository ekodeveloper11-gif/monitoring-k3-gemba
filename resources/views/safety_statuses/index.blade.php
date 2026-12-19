@extends('layouts.app')

@section('title', 'Master Kategori Status')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900">Master Kategori Status K3 &amp; Lingkungan</h1>
        <p class="mt-1 text-sm text-slate-500">Konfigurasi label, warna indikator, kebijakan foto wajib, dan pemicu notifikasi untuk tiap kategori status.</p>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        @foreach($statuses as $status)
            <div class="card-k3 p-5">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="h-5 w-5 rounded-full shadow-sm" style="background-color: {{ $status->color_hex }}"></span>
                        <span class="font-mono text-xs font-extrabold uppercase text-slate-500">{{ $status->code }}</span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $status->priority === 'critical' ? 'bg-red-100 text-red-700' : ($status->priority === 'high' ? 'bg-orange-100 text-orange-700' : 'bg-emerald-100 text-emerald-700') }}">
                        {{ $status->priority }}
                    </span>
                </div>

                <form method="POST" action="{{ route('safety-statuses.update', $status) }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500">Label Status</label>
                        <input type="text" name="name" value="{{ $status->name }}" required class="form-input-k3 mt-1">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500">Warna Hex</label>
                            <input type="color" name="color_hex" value="{{ $status->color_hex }}" class="mt-1 h-9 w-full cursor-pointer rounded-lg border border-slate-300 bg-white p-1">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500">Prioritas</label>
                            <select name="priority" class="form-input-k3 mt-1">
                                <option value="normal" @selected($status->priority === 'normal')>Normal</option>
                                <option value="high" @selected($status->priority === 'high')>High</option>
                                <option value="critical" @selected($status->priority === 'critical')>Critical</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-500">Deskripsi</label>
                        <textarea name="description" rows="2" class="form-input-k3 mt-1 text-xs">{{ $status->description }}</textarea>
                    </div>

                    <div class="space-y-2 rounded-xl bg-slate-50 p-3 text-xs">
                        <label class="flex items-center gap-2 font-semibold text-slate-700">
                            <input type="checkbox" name="requires_photo" value="1" @checked($status->requires_photo) class="rounded border-slate-300 text-beva-600">
                            <span>Wajib Lampirkan Foto Bukti</span>
                        </label>
                        <label class="flex items-center gap-2 font-semibold text-slate-700">
                            <input type="checkbox" name="triggers_notification" value="1" @checked($status->triggers_notification) class="rounded border-slate-300 text-beva-600">
                            <span>Memicu Notifikasi Otomatis</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-primary w-full text-xs">Simpan Pengaturan</button>
                </form>
            </div>
        @endforeach
    </div>
</div>
@endsection
