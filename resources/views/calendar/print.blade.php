<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kalender K3 — {{ $monthName }} {{ $year }} ({{ $isAllMode ? 'ALL Departemen' : $selectedDepartment?->code }})</title>
    @vite(['resources/css/app.css'])
    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        html, body {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .print-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                max-width: none !important;
                width: 100% !important;
            }
            .page-break-before {
                page-break-before: always;
                break-before: page;
            }
            .avoid-break {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased">
@php
    $kpi = $calendarData['kpi'];
    $deptTitle = $isAllMode
        ? "ALL — Semua Departemen ({$departmentsCount} Departemen Aktif)"
        : "{$selectedDepartment->code} — {$selectedDepartment->name}";
    $complianceValue = $isAllMode ? ($kpi['compliance_rate'] ?? $kpi['filled_pct']) : $kpi['filled_pct'];
    $totalWeeks = (int) ceil(($calendarData['start_day_of_week'] + $calendarData['days_in_month']) / 7);
@endphp

<!-- Toolbar Aksi (Disembunyikan saat dicetak) -->
<div class="print:hidden sticky top-0 z-40 border-b border-slate-200 bg-white/95 px-4 py-3 shadow-sm backdrop-blur">
    <div class="mx-auto flex max-w-[297mm] flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="{{ route('calendar.index', ['department_id' => $isAllMode ? 'all' : $selectedDepartment?->id, 'month' => $month, 'year' => $year]) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                &larr; Kembali ke Kalender
            </a>
            <div class="text-xs text-slate-500">
                Pratinjau Cetak <strong class="text-slate-800">A4 Landscape (1 Halaman)</strong>
                @if($monthlyFindings->count() > 0)
                    &bull; + Halaman 2: {{ $monthlyFindings->count() }} Temuan Merah/Oranye
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2">
            <button type="button"
                    onclick="window.print()"
                    class="inline-flex items-center gap-2 rounded-lg bg-beva-600 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-beva-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak / Simpan PDF (A4 Landscape)
            </button>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- HALAMAN 1: KOP + KPI + GRID KALENDER 1 BULAN PENUH + LEGENDA            -->
<!-- ======================================================================= -->
<div class="print-sheet mx-auto my-5 max-w-[285mm] rounded-2xl border border-slate-200 bg-white p-5 shadow-lg print:my-0">
    <!-- Kop Header Resmi PT. Bevananda Mustika -->
    <div class="flex items-center justify-between border-b-2 border-slate-900 pb-2.5">
        <div class="flex items-center gap-3">
            <div class="flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-xl bg-beva-700 text-white font-black text-base tracking-tight">
                BM
            </div>
            <div>
                <div class="text-[11px] font-extrabold uppercase tracking-widest text-beva-700">
                    PT. BEVANANDA MUSTIKA &bull; ISO 45001 &amp; ISO 14001
                </div>
                <h1 class="text-xl font-black tracking-tight text-slate-900 leading-tight">
                    SAFETY &amp; ENVIRONMENTAL CROSS CALENDAR
                </h1>
                <div class="mt-0.5 text-xs font-semibold text-slate-600">
                    Departemen: <strong class="text-slate-900">{{ $deptTitle }}</strong>
                </div>
            </div>
        </div>
        <div class="text-right">
            <div class="inline-flex items-center rounded-lg bg-slate-900 px-3 py-1 text-sm font-black uppercase tracking-wide text-white">
                {{ $monthName }} {{ $year }}
            </div>
            <div class="mt-1 text-[10px] font-medium text-slate-500">
                Dicetak: {{ $printedAt }}
            </div>
        </div>
    </div>

    <!-- 5 Ringkasan KPI Bulanan + Hari Tanpa LTI / Fatality -->
    @php
        $ltiTone = $daysWithoutLti['tone'] ?? 'emerald';
        $ltiPrintBox = match ($ltiTone) {
            'red' => 'border-red-300 bg-red-600 text-white',
            'amber' => 'border-amber-300 bg-amber-400 text-slate-950',
            default => 'border-emerald-300 bg-emerald-600 text-white',
        };
        $ltiPrintSub = $ltiTone === 'amber' ? 'text-slate-900/85' : 'text-white/90';
    @endphp
    <div class="mt-3 grid grid-cols-5 gap-2">
        <div class="rounded-xl border px-3 py-2 {{ $ltiPrintBox }}">
            <div class="text-[9px] font-extrabold uppercase tracking-wider {{ $ltiPrintSub }}">Hari Tanpa LTI / Fatality</div>
            <div class="mt-0.5 flex items-baseline gap-1.5">
                <span class="text-xl font-black leading-none">{{ $daysWithoutLti['display'] }}</span>
                @if($daysWithoutLti['best_record_display'])
                    <span class="text-[9px] font-bold {{ $ltiPrintSub }}">Rekor: {{ $daysWithoutLti['best_record_display'] }}</span>
                @endif
            </div>
            <div class="mt-0.5 truncate text-[9px] font-semibold {{ $ltiPrintSub }}">{{ $daysWithoutLti['subtext'] }}</div>
        </div>
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2">
            <div class="text-[9px] font-bold uppercase tracking-wider text-emerald-700">Total Hari OK (Hijau)</div>
            <div class="mt-0.5 flex items-baseline gap-1">
                <span class="text-xl font-black text-emerald-700 leading-none">{{ $kpi['ok'] }}</span>
                <span class="text-[10px] font-bold text-emerald-600">/ {{ $kpi['total_days'] }} hr ({{ $kpi['ok_pct'] }}%)</span>
            </div>
        </div>
        <div class="rounded-xl border border-orange-200 bg-orange-50 px-3 py-2">
            <div class="text-[9px] font-bold uppercase tracking-wider text-orange-700">Isu Lingkungan (Oranye)</div>
            <div class="mt-0.5 flex items-baseline gap-1">
                <span class="text-xl font-black text-orange-600 leading-none">{{ $kpi['env_issue'] }}</span>
                <span class="text-[10px] font-bold text-orange-600">kasus ({{ $kpi['env_issue_days'] }} hr)</span>
            </div>
        </div>
        <div class="rounded-xl border border-red-200 bg-red-50 px-3 py-2">
            <div class="text-[9px] font-bold uppercase tracking-wider text-red-700">Isu K3 (Merah)</div>
            <div class="mt-0.5 flex items-baseline gap-1">
                <span class="text-xl font-black text-red-600 leading-none">{{ $kpi['k3_issue'] }}</span>
                <span class="text-[10px] font-bold text-red-600">kasus ({{ $kpi['k3_issue_days'] }} hr)</span>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2">
            <div class="text-[9px] font-bold uppercase tracking-wider text-slate-600">Kepatuhan Pengisian</div>
            <div class="mt-0.5 flex items-baseline gap-1">
                <span class="text-xl font-black text-slate-900 leading-none">{{ $complianceValue }}%</span>
                <span class="text-[10px] font-semibold text-slate-500">
                    @if($isAllMode)
                        ({{ $kpi['filled_slots'] }}/{{ $kpi['total_slots'] }})
                    @else
                        ({{ $kpi['filled'] }}/{{ $kpi['total_days'] }} hr)
                    @endif
                </span>
            </div>
        </div>
    </div>

    <!-- Grid Kalender 1 Bulan Penuh -->
    <div class="mt-3 rounded-xl border border-slate-300 overflow-hidden">
        <!-- Header Hari -->
        <div class="grid grid-cols-7 border-b border-slate-300 bg-slate-100 text-center">
            @foreach(['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $idx => $dayName)
                <div class="py-1.5 text-[11px] font-black uppercase tracking-wider border-r last:border-r-0 border-slate-200 {{ $idx === 0 ? 'text-red-600' : ($idx === 6 ? 'text-amber-700' : 'text-slate-700') }}">
                    {{ $dayName }}
                </div>
            @endforeach
        </div>

        <!-- Sel Tanggal -->
        <div class="grid grid-cols-7 bg-white">
            @for($b = 0; $b < $calendarData['start_day_of_week']; $b++)
                <div class="{{ $totalWeeks >= 6 ? 'h-[62px]' : 'h-[76px]' }} border-b border-r border-slate-200 bg-slate-50/60"></div>
            @endfor

            @foreach($calendarData['days'] as $dayObj)
                @php
                    $rec = $dayObj['record'];
                    $status = $rec['overall_status'] ?? null;
                    $incCount = (int) ($rec['incidents_count'] ?? 0);
                    $circleBg = match ($status) {
                        'ok' => 'bg-emerald-500 text-white',
                        'env_issue' => 'bg-orange-500 text-white',
                        'k3_issue' => 'bg-red-600 text-white',
                        default => 'bg-slate-200 text-slate-600',
                    };
                    $cellBg = match ($status) {
                        'ok' => 'bg-emerald-50/40',
                        'env_issue' => 'bg-orange-50/50',
                        'k3_issue' => 'bg-red-50/50',
                        default => 'bg-white',
                    };
                @endphp
                <div class="relative flex flex-col items-center justify-center border-b border-r border-slate-200 {{ $cellBg }} {{ $totalWeeks >= 6 ? 'h-[62px]' : 'h-[76px]' }} p-1">
                    <!-- Bulatan Tanggal -->
                    <div class="relative flex {{ $totalWeeks >= 6 ? 'h-10 w-10' : 'h-12 w-12' }} flex-col items-center justify-center rounded-full font-black shadow-xs {{ $circleBg }}">
                        <span class="{{ $totalWeeks >= 6 ? 'text-sm' : 'text-base' }} leading-none">{{ $dayObj['day'] }}</span>
                        @if($isAllMode)
                            <span class="mt-0.5 text-[8px] font-bold leading-none opacity-95">
                                {{ $dayObj['reported_count'] ?? 0 }}/{{ $dayObj['total_departments'] ?? $departmentsCount }}
                            </span>
                        @else
                            <span class="mt-0.5 text-[8px] font-bold uppercase leading-none opacity-90">
                                {{ $status === 'ok' ? 'OK' : ($status === 'env_issue' ? 'ENV' : ($status === 'k3_issue' ? 'K3' : '-')) }}
                            </span>
                        @endif

                        <!-- Badge Jumlah Kejadian -->
                        @if($incCount > 0)
                            <span class="absolute -right-1.5 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-amber-400 px-1 text-[9px] font-black text-slate-950 ring-1 ring-white">
                                {{ $incCount }}
                            </span>
                        @endif
                    </div>

                    @if($dayObj['is_today'])
                        <span class="mt-0.5 text-[8px] font-extrabold uppercase tracking-wider text-beva-700">Hari Ini</span>
                    @endif
                </div>
            @endforeach

            @php
                $totalRendered = $calendarData['start_day_of_week'] + $calendarData['days_in_month'];
                $trailingBlanks = (7 - ($totalRendered % 7)) % 7;
            @endphp
            @for($t = 0; $t < $trailingBlanks; $t++)
                <div class="{{ $totalWeeks >= 6 ? 'h-[62px]' : 'h-[76px]' }} border-b border-r border-slate-200 bg-slate-50/60"></div>
            @endfor
        </div>
    </div>

    <!-- Legenda Warna & Footer -->
    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[10px] text-slate-600">
        <div class="flex flex-wrap items-center gap-4 font-semibold">
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-emerald-500"></span> OK / Aman</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-orange-500"></span> Isu Lingkungan</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-red-600"></span> Isu K3</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-slate-200 border border-slate-300"></span> Belum Diisi</span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-flex h-3.5 min-w-[14px] items-center justify-center rounded-full bg-amber-400 px-1 text-[8px] font-black text-slate-950">2</span>
                Jumlah Kejadian
            </span>
            @if($isAllMode)
                <span class="inline-flex items-center gap-1 text-slate-500">
                    &bull; Angka <strong>x/{{ $departmentsCount }}</strong> = Progres departemen melapor
                </span>
            @endif
        </div>
        <div class="font-semibold text-slate-500">
            Dokumen Sistem Monitoring K3 &amp; Lingkungan — PT. Bevananda Mustika
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- HALAMAN 2 (OPSIONAL): TABEL RINGKAS TEMUAN MERAH & ORANYE BULAN INI     -->
<!-- ======================================================================= -->
@if($monthlyFindings->count() > 0)
    <div class="print-sheet page-break-before mx-auto my-5 max-w-[285mm] rounded-2xl border border-slate-200 bg-white p-5 shadow-lg print:my-0">
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-2">
            <div>
                <div class="text-[10px] font-extrabold uppercase tracking-widest text-beva-700">
                    PT. BEVANANDA MUSTIKA &bull; REKAP TEMUAN BULANAN
                </div>
                <h2 class="text-base font-black text-slate-900">
                    Daftar Temuan Isu K3 (Merah) &amp; Lingkungan (Oranye) — {{ $monthName }} {{ $year }}
                </h2>
                <div class="text-xs text-slate-600">Cakupan: <strong>{{ $deptTitle }}</strong> ({{ $monthlyFindings->count() }} kejadian)</div>
            </div>
            <div class="text-right text-[10px] text-slate-500">
                Dicetak: {{ $printedAt }}
            </div>
        </div>

        <table class="mt-3 w-full border-collapse text-left text-[11px]">
            <thead>
                <tr class="bg-slate-100 text-[10px] font-extrabold uppercase tracking-wider text-slate-700">
                    <th class="border border-slate-300 px-2 py-1.5 w-8 text-center">No</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-24">Tanggal</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-16 text-center">Jam</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-24">Dept</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-40">Kategori &amp; Severity</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-32">Lokasi</th>
                    <th class="border border-slate-300 px-2 py-1.5">Uraian Temuan</th>
                    <th class="border border-slate-300 px-2 py-1.5 w-28">Pelapor</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyFindings as $idx => $inc)
                    <tr class="avoid-break {{ $inc->category === 'k3_issue' ? 'bg-red-50/40' : 'bg-orange-50/40' }}">
                        <td class="border border-slate-300 px-2 py-1.5 text-center font-bold">{{ $idx + 1 }}</td>
                        <td class="border border-slate-300 px-2 py-1.5 font-semibold whitespace-nowrap">
                            {{ $inc->safetyRecord?->record_date?->translatedFormat('d M Y') }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 text-center whitespace-nowrap">
                            {{ $inc->formatted_time ? $inc->formatted_time.' WIB' : '-' }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5 font-bold">
                            {{ $inc->safetyRecord?->department?->code ?? '-' }}
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5">
                            @if($inc->category === 'k3_issue')
                                <span class="inline-block rounded bg-red-600 px-1.5 py-0.5 text-[9px] font-extrabold text-white">ISU K3</span>
                                @if($inc->k3_category_label)
                                    <span class="ml-1 font-bold text-red-700">{{ $inc->k3_category_label }}</span>
                                @endif
                            @else
                                <span class="inline-block rounded bg-orange-500 px-1.5 py-0.5 text-[9px] font-extrabold text-white">LINGKUNGAN</span>
                            @endif
                        </td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $inc->location ?: '-' }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $inc->notes }}</td>
                        <td class="border border-slate-300 px-2 py-1.5">{{ $inc->creator?->name ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

</body>
</html>
