@extends('layouts.app')

@section('title', 'Audit Trail ISO / K3')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Audit Trail Perubahan Status K3 &amp; Lingkungan</h1>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Rekaman historis siapa dan kapan setiap status tanggal dibuat, diubah, atau di-reset sebagai bukti audit ISO 45001 / ISO 14001.</p>
    </div>

    <!-- Filter -->
    <div class="card-k3 p-4">
        <form method="GET" action="{{ route('audit.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <select name="department_id" class="form-input-k3">
                <option value="">Semua Departemen</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" @selected(request('department_id') == $dept->id)>{{ $dept->code }} — {{ $dept->name }}</option>
                @endforeach
            </select>
            <select name="action" class="form-input-k3">
                <option value="">Semua Aksi</option>
                <option value="created" @selected(request('action') === 'created')>Created (Input Baru)</option>
                <option value="updated" @selected(request('action') === 'updated')>Updated (Perubahan)</option>
                <option value="deleted" @selected(request('action') === 'deleted')>Deleted (Reset)</option>
            </select>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-input-k3" title="Tanggal Kejadian Dari">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-input-k3" title="Tanggal Kejadian Sampai">
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                <a href="{{ route('audit.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="card-k3 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-800/70 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3.5">Waktu Log</th>
                        <th class="px-4 py-3.5">User / Pelaku</th>
                        <th class="px-4 py-3.5">Dept &amp; Tanggal</th>
                        <th class="px-4 py-3.5">Aksi</th>
                        <th class="px-4 py-3.5">Perubahan Status</th>
                        <th class="px-4 py-3.5">Catatan Baru</th>
                        <th class="px-4 py-3.5">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600 dark:text-slate-400">
                                {{ $log->created_at?->translatedFormat('d M Y H:i:s') }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-bold text-slate-800 dark:text-slate-200">
                                {{ $log->user?->name ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-extrabold text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $log->department?->code }}</span>
                                <span class="ml-1 text-xs text-slate-600 dark:text-slate-400">{{ $log->record_date?->translatedFormat('d M Y') }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold uppercase {{ $log->action === 'created' ? 'bg-emerald-100 text-emerald-700' : ($log->action === 'updated' ? 'bg-blue-100 text-blue-700' : 'bg-red-100 text-red-700') }}">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs font-semibold">
                                <span class="text-slate-400">{{ $log->old_status ?: 'kosong' }}</span>
                                &rarr;
                                <span class="text-slate-900 dark:text-white">{{ $log->new_status ?: 'kosong' }}</span>
                            </td>
                            <td class="max-w-xs truncate px-4 py-3 text-xs text-slate-600 dark:text-slate-300">
                                {{ $log->new_notes ?: '-' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-[11px] text-slate-400">
                                {{ $log->ip_address ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada catatan audit trail.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
