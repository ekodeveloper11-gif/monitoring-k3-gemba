@extends('layouts.app')

@section('title', 'Master Pengguna')

@section('content')
<div x-data="{ resetModalOpen: false, resetUserName: '', resetActionUrl: '' }" class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Master Pengguna</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola akun Admin/MR, PIC Departemen, Viewer, nomor WhatsApp notifikasi, serta status aktif.</p>
        </div>
        <a href="{{ route('users.create') }}" class="btn-primary">
            + Tambah Pengguna
        </a>
    </div>

    <!-- Filter Form -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama, NIK, email, WA..." class="form-input-k3">
            <select name="department_id" class="form-input-k3">
                <option value="">Semua Departemen</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->code }} — {{ $dept->name }}</option>
                @endforeach
            </select>
            <select name="role" class="form-input-k3">
                <option value="">Semua Role</option>
                @foreach($roles as $rKey => $rLabel)
                    <option value="{{ $rKey }}" @selected(request('role') === $rKey)>{{ $rLabel }}</option>
                @endforeach
            </select>
            <select name="status" class="form-input-k3">
                <option value="">Semua Status</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('users.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3.5">Pengguna</th>
                        <th class="px-4 py-3.5">Departemen</th>
                        <th class="px-4 py-3.5">Role</th>
                        <th class="px-4 py-3.5">WhatsApp</th>
                        <th class="px-4 py-3.5 text-center">Notifikasi</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->email }}</div>
                                @if($u->nik)
                                    <div class="text-[11px] text-slate-400">NIK: {{ $u->nik }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                @if($u->department)
                                    <span class="inline-flex rounded-md bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-800">{{ $u->department->code }}</span>
                                    <div class="mt-0.5 text-xs text-slate-500">{{ $u->department->name }}</div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $u->isAdmin() ? 'bg-purple-100 text-purple-800' : ($u->isPic() ? 'bg-beva-100 text-beva-800' : ($u->isAuditor() ? 'bg-teal-100 text-teal-800' : 'bg-slate-100 text-slate-700')) }}">
                                    {{ $u->role_label }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-slate-600">
                                {{ $u->phone ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                <form method="POST" action="{{ route('users.toggle-notification', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            title="Klik untuk ubah status penerima notifikasi"
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold transition {{ $u->receive_notifications ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-100 text-slate-500 hover:bg-slate-200' }}">
                                        {{ $u->receive_notifications ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-center">
                                @if($u->is_active)
                                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <a href="{{ route('users.edit', $u) }}" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">Edit</a>

                                    <button type="button"
                                            @click="resetUserName = @js($u->name); resetActionUrl = '{{ route('users.reset-password', $u) }}'; resetModalOpen = true"
                                            class="rounded-lg border border-beva-200 bg-beva-50 px-2.5 py-1 text-xs font-bold text-beva-700 hover:bg-beva-100">
                                        Reset PW
                                    </button>

                                    @if($u->id !== auth()->id() && ! $u->isSuperAdmin())
                                        <form method="POST" action="{{ route('users.toggle-status', $u) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700 hover:bg-amber-100">
                                                {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('users.destroy', $u) }}"
                                              onsubmit="return confirm('Hapus permanen pengguna {{ addslashes($u->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700 hover:bg-red-100">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Data pengguna tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </div>

    <!-- Modal Reset Password -->
    <div x-show="resetModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
        <div @click.away="resetModalOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 class="text-lg font-extrabold text-slate-900">Reset Password Pengguna</h3>
            <p class="mt-1 text-xs text-slate-500">Tetapkan password baru untuk <strong x-text="resetUserName"></strong>.</p>

            <form method="POST" :action="resetActionUrl" class="mt-4 space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Password Baru *</label>
                    <input type="password" name="new_password" required minlength="8" class="form-input-k3 mt-1">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700">Konfirmasi Password Baru *</label>
                    <input type="password" name="new_password_confirmation" required minlength="8" class="form-input-k3 mt-1">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="resetModalOpen = false" class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan Password Baru</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
