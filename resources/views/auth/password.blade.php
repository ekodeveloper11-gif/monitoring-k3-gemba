@extends('layouts.app')

@section('title', 'Ubah Password')

@section('content')
<div class="mx-auto max-w-lg">
    <div class="mb-5">
        <h1 class="text-xl font-extrabold text-slate-900">Ubah Password</h1>
        <p class="mt-1 text-sm text-slate-500">Perbarui kata sandi akun Anda secara berkala untuk keamanan akses sistem K3.</p>
    </div>

    <div class="card-k3 p-6">
        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-semibold text-slate-700">Password Saat Ini</label>
                <input id="current_password" name="current_password" type="password" required class="form-input-k3 mt-1">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700">Password Baru</label>
                <input id="password" name="password" type="password" required minlength="8" class="form-input-k3 mt-1">
                <p class="mt-1 text-xs text-slate-500">Minimal 8 karakter.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700">Konfirmasi Password Baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" class="form-input-k3 mt-1">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <a href="{{ route('calendar.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary">Simpan Password Baru</button>
            </div>
        </form>
    </div>
</div>
@endsection
