@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
<div class="mx-auto max-w-2xl space-y-5">
    <div>
        <a href="{{ route('users.index') }}" class="text-xs font-bold text-beva-600 hover:underline">&larr; Kembali ke Master Pengguna</a>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Tambah Pengguna Baru</h1>
    </div>

    <div class="card-k3 p-6">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-semibold text-slate-700">Nama Lengkap *</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="nik" class="block text-sm font-semibold text-slate-700">NIK (Opsional)</label>
                    <input id="nik" name="nik" type="text" value="{{ old('nik') }}" placeholder="Contoh: BM-0123" class="form-input-k3 mt-1">
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">Email *</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@bevananda.co.id" class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-semibold text-slate-700">Nomor WhatsApp</label>
                    <input id="phone" name="phone" type="text" value="{{ old('phone') }}" placeholder="6281234567890" class="form-input-k3 mt-1">
                    <p class="mt-1 text-[11px] text-slate-400">Format 628xxx (atau 08xxx, otomatis dinormalisasi ke 628xxx).</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="role" class="block text-sm font-semibold text-slate-700">Role / Hak Akses *</label>
                    <select id="role" name="role" required class="form-input-k3 mt-1">
                        @foreach($roles as $rKey => $rLabel)
                            <option value="{{ $rKey }}" @selected(old('role', 'pic') === $rKey)>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="department_id" class="block text-sm font-semibold text-slate-700">Departemen (Wajib untuk PIC)</label>
                    <select id="department_id" name="department_id" class="form-input-k3 mt-1">
                        <option value="">-- Pilih Departemen --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" @selected(old('department_id') == $dept->id)>{{ $dept->code }} — {{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700">Password *</label>
                    <input id="password" name="password" type="password" required minlength="8" class="form-input-k3 mt-1">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi Password *</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="form-input-k3 mt-1">
                </div>
            </div>

            <div class="space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <label class="flex items-start gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="receive_notifications" value="1" @checked(old('receive_notifications')) class="mt-0.5 rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    <span>
                        <strong class="block">Terima Notifikasi Alert K3 &amp; Lingkungan</strong>
                        <span class="text-xs text-slate-500">Otomatis menerima notifikasi In-App, Email, dan WhatsApp saat ada temuan Oranye/Merah di semua departemen.</span>
                    </span>
                </label>

                <label class="flex items-center gap-2.5 text-sm font-medium text-slate-700">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-beva-600 focus:ring-beva-500">
                    <span>Akun Aktif (dapat login)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </div>
</div>
@endsection
