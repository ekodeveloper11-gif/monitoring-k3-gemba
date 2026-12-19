@extends('layouts.app')

@section('title', 'Edit Laporan ' . $report->report_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex rounded-md bg-beva-100 px-2 py-0.5 font-mono text-xs font-bold text-beva-800 dark:bg-beva-900/50 dark:text-beva-200">
                {{ $report->report_number }}
            </span>
            <h1 class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white">
                Edit Laporan Kecelakaan Kerja
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Perbarui data investigasi, tindakan perbaikan/pencegahan, atau pengesahan formulir BM-F-WM-12 R02.
            </p>
        </div>
        <a href="{{ route('accident-reports.show', $report) }}" class="btn-secondary text-xs sm:text-sm">
            &larr; Kembali ke Detail
        </a>
    </div>

    <form method="POST" action="{{ route('accident-reports.update', $report) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('accident_reports._form')
    </form>
</div>
@endsection
