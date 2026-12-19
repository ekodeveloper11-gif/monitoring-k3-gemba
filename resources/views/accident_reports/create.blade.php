@extends('layouts.app')

@section('title', 'Buat Laporan Kecelakaan Kerja')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <span class="inline-flex rounded-md bg-red-100 px-2 py-0.5 text-xs font-bold text-red-800 dark:bg-red-900/50 dark:text-red-300">
                Form BM-F-WM-12 R02
            </span>
            <h1 class="mt-1.5 text-2xl font-extrabold text-slate-900 dark:text-white">
                Buat Laporan Kecelakaan Kerja Baru
            </h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Lengkapi formulir Bagian A sampai G dengan informasi yang akurat untuk investigasi K3.
            </p>
        </div>
        <a href="{{ route('accident-reports.index') }}" class="btn-secondary text-xs sm:text-sm">
            &larr; Kembali ke Daftar
        </a>
    </div>

    <form method="POST" action="{{ route('accident-reports.store') }}" enctype="multipart/form-data">
        @csrf
        @include('accident_reports._form')
    </form>
</div>
@endsection
