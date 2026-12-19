@extends('layouts.app')

@section('title', 'Notifikasi Temuan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white">Notifikasi Temuan K3 &amp; Lingkungan</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Anda memiliki <strong class="dark:text-slate-200">{{ $unreadCount }}</strong> notifikasi yang belum dibaca.
            </p>
        </div>
        @if($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn-secondary">
                    Tandai Semua Sudah Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="card-k3 divide-y divide-slate-100 overflow-hidden dark:divide-slate-800">
        @forelse($notifications as $notif)
            @php
                $data = $notif->data;
                $isUnread = is_null($notif->read_at);
                $isK3 = ($data['status'] ?? '') === 'k3_issue';
            @endphp
            <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between {{ $isUnread ? 'bg-blue-50/40 dark:bg-beva-900/20' : 'bg-white dark:bg-slate-900' }}">
                <div class="flex items-start gap-3.5">
                    <div class="mt-1 flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl {{ $isK3 ? 'bg-red-100 text-red-600' : 'bg-orange-100 text-orange-600' }}">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $isK3 ? 'bg-red-100 text-red-700' : 'bg-orange-100 text-orange-700' }}">
                                {{ $data['status_label'] ?? 'Temuan' }}
                            </span>
                            @if(!empty($data['k3_category_label']))
                                <span class="rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-extrabold text-white">
                                    {{ $data['k3_category_label'] }}
                                </span>
                            @endif
                            <span class="text-sm font-extrabold text-slate-900 dark:text-white">
                                {{ $data['department_code'] ?? '-' }} — {{ $data['department_name'] ?? '-' }}
                            </span>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                                ({{ $data['record_date_formatted'] ?? '-' }}{{ !empty($data['incident_time']) ? ' • ' . $data['incident_time'] . ' WIB' : '' }})
                            </span>
                            @if(!empty($data['location']))
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">📍 {{ $data['location'] }}</span>
                            @endif
                            @if($isUnread)
                                <span class="rounded-md bg-beva-600 px-1.5 py-0.5 text-[10px] font-bold uppercase text-white">Baru</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">{{ $data['notes'] ?? '-' }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-slate-400">
                            <span>Pelapor: <strong class="text-slate-600 dark:text-slate-300">{{ $data['reporter_name'] ?? '-' }}</strong></span>
                            <span>{{ $notif->created_at->translatedFormat('d M Y H:i') }} ({{ $notif->created_at->diffForHumans() }})</span>
                        </div>
                    </div>
                </div>

                <div class="flex flex-shrink-0 items-center gap-2">
                    @if(!empty($data['photo_url']))
                        <button type="button"
                                onclick="window.openK3Lightbox('{{ $data['photo_url'] }}', '{{ e(($data['department_code'] ?? '') . ' — ' . ($data['record_date_formatted'] ?? '')) }}')"
                                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            Lihat Foto
                        </button>
                    @endif

                    <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                        @csrf
                        <input type="hidden" name="redirect" value="1">
                        <button type="submit" class="btn-primary text-xs">
                            Buka Tanggal
                        </button>
                    </form>

                    @if($isUnread)
                        <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">
                                Tandai Dibaca
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-12 text-center text-sm text-slate-500">
                Belum ada notifikasi temuan K3 atau Lingkungan.
            </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
        <div>{{ $notifications->links() }}</div>
    @endif
</div>
@endsection
