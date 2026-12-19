<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Gemba Walk K3 — {{ $gembaWalk->document_number }}</title>
    <style>
        @page { margin: 12mm 12mm 14mm 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #0f172a; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        .kop-table { border-bottom: 2px solid #0f172a; margin-bottom: 8px; }
        .kop-table td { border: none; padding: 4px 6px; vertical-align: middle; }
        .kop-title { font-size: 15px; font-weight: bold; text-align: center; color: #000000; letter-spacing: 0.5px; }
        .kop-subtitle { font-size: 13px; font-weight: bold; text-align: center; color: #000000; margin-top: 2px; }
        .meta-table td { border: 1px solid #cbd5e1; padding: 4px 6px; }
        .meta-lbl { width: 16%; background: #f8fafc; font-weight: bold; color: #334155; }
        .sec-header { background: #1e3a8a; color: #ffffff; font-weight: bold; font-size: 9px; padding: 4px 7px; margin-top: 10px; text-transform: uppercase; }
        .items-table th { background: #f1f5f9; border: 1px solid #94a3b8; padding: 4px 6px; font-size: 8.5px; text-align: left; }
        .items-table td { border: 1px solid #94a3b8; padding: 4px 6px; vertical-align: top; }
        .badge-ok { display: inline-block; background: #dcfce7; color: #166534; font-weight: bold; padding: 2px 6px; border-radius: 3px; font-size: 8px; }
        .badge-not-ok { display: inline-block; background: #dc2626; color: #ffffff; font-weight: bold; padding: 2px 6px; border-radius: 3px; font-size: 8px; }
        .badge-na { display: inline-block; background: #e2e8f0; color: #475569; font-weight: bold; padding: 2px 6px; border-radius: 3px; font-size: 8px; }
        .thumb { max-width: 110px; max-height: 75px; border: 1px solid #cbd5e1; margin: 3px 4px 0 0; }
    </style>
</head>
<body>
@php
    $logoBevananda = public_path('images/logo-bevananda.png');
    $logoK3 = public_path('images/logo-k3.jpg');
    $okCount = $gembaWalk->results->where('result', 'ok')->count();
    $notOkCount = $gembaWalk->results->where('result', 'not_ok')->count();
    $naCount = $gembaWalk->results->where('result', 'na')->count();
@endphp

<!-- KOP RESMI -->
<table class="kop-table">
    <tr>
        <td style="width: 18%; text-align: center;">
            @if(file_exists($logoBevananda))
                <img src="{{ $logoBevananda }}" alt="BM Bevananda" style="max-height: 48px; max-width: 90px;">
            @endif
        </td>
        <td style="width: 64%; text-align: center;">
            <div class="kop-title">LAPORAN GEMBA WALK K3</div>
            <div class="kop-subtitle">PT. BEVANANDA MUSTIKA</div>
        </td>
        <td style="width: 18%; text-align: center;">
            @if(file_exists($logoK3))
                <img src="{{ $logoK3 }}" alt="Logo K3" style="max-height: 50px; max-width: 90px;">
            @endif
        </td>
    </tr>
</table>

<!-- INFORMASI DOKUMEN -->
<table class="meta-table">
    <tr>
        <td class="meta-lbl">No. Dokumen</td>
        <td style="width: 34%;"><strong>{{ $gembaWalk->document_number }}</strong></td>
        <td class="meta-lbl">Tanggal</td>
        <td style="width: 34%;">{{ $gembaWalk->inspection_date->translatedFormat('d F Y') }}</td>
    </tr>
    <tr>
        <td class="meta-lbl">Lokasi</td>
        <td><strong>{{ $gembaWalk->location?->name ?? '-' }}</strong></td>
        <td class="meta-lbl">Auditor</td>
        <td>{{ $gembaWalk->auditor?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="meta-lbl">Status</td>
        <td><strong>{{ $gembaWalk->status_label }}</strong></td>
        <td class="meta-lbl">Ringkasan</td>
        <td><strong>{{ $okCount }} OK</strong> &bull; <strong style="color:#dc2626;">{{ $notOkCount }} NOT OK</strong> &bull; {{ $naCount }} N/A</td>
    </tr>
    @if($gembaWalk->notes)
        <tr>
            <td class="meta-lbl">Catatan Umum</td>
            <td colspan="3">{{ $gembaWalk->notes }}</td>
        </tr>
    @endif
</table>

<!-- RINCIAN CHECKLIST PER KELOMPOK -->
@foreach($groupedResults as $templateId => $items)
    @php $tpl = $items->first()?->template; @endphp
    <div class="sec-header">{{ $tpl?->title ?? 'Item Pemeriksaan' }}</div>
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 35%;">Item Pemeriksaan</th>
                <th style="width: 11%; text-align: center;">Hasil</th>
                <th style="width: 16%;">PIC Lokasi</th>
                <th style="width: 33%;">Catatan Temuan &amp; Foto Bukti</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $res)
                <tr>
                    <td style="text-align: center; font-weight: bold;">{{ $idx + 1 }}</td>
                    <td>{{ $res->templateItem?->item_text ?? '-' }}</td>
                    <td style="text-align: center;">
                        @if($res->result === 'ok')
                            <span class="badge-ok">OK</span>
                        @elseif($res->result === 'not_ok')
                            <span class="badge-not-ok">NOT OK</span>
                        @else
                            <span class="badge-na">N/A</span>
                        @endif
                    </td>
                    <td>{{ $res->pic?->name ?? '-' }}</td>
                    <td>
                        @if($res->result === 'not_ok')
                            <div>{{ $res->finding_notes }}</div>
                            @if(!empty($resultPhotoUris[$res->id]))
                                <div style="margin-top: 3px;">
                                    @foreach($resultPhotoUris[$res->id] as $uri)
                                        <img src="{{ $uri }}" class="thumb" alt="Foto">
                                    @endforeach
                                </div>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endforeach

<div style="margin-top: 14px; font-size: 8px; color: #64748b; text-align: right;">
    Dicetak pada: {{ now()->translatedFormat('d F Y H:i') }} WIB — Sistem Monitoring K3 &amp; Lingkungan PT. Bevananda Mustika
</div>
</body>
</html>
