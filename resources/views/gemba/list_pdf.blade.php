<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Dokumen Gemba Walk K3</title>
    <style>
        @page { margin: 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1e293b; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #1e3a8a; margin: 0; }
        .subtitle { font-size: 10px; color: #475569; margin-top: 3px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 7px; text-align: left; }
        th { background-color: #1e3a8a; color: #ffffff; font-size: 9.5px; text-transform: uppercase; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 8.5px; font-weight: bold; }
        .badge-approved { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }
        .badge-rejected { background: #fee2e2; color: #991b1b; }
        .badge-draft { background: #e2e8f0; color: #334155; }
        .footer { margin-top: 12px; font-size: 9px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    @php
        $bevaPath = public_path('images/logo-bevananda.png');
        $k3Path = public_path('images/logo-k3.jpg');
        $bevaLogo = file_exists($bevaPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($bevaPath)) : null;
        $k3Logo = file_exists($k3Path) ? 'data:image/jpeg;base64,'.base64_encode(file_get_contents($k3Path)) : null;
    @endphp
    <div class="header">
        <table style="width:100%; border-collapse:collapse; margin:0; border:none;">
            <tr>
                <td style="width:85px; border:none; padding:0; text-align:left; vertical-align:middle; background:transparent;">
                    @if($bevaLogo)
                        <img src="{{ $bevaLogo }}" alt="Bevananda" style="height:46px; width:auto;">
                    @endif
                </td>
                <td style="border:none; padding:0 10px; text-align:center; vertical-align:middle; background:transparent;">
                    <div class="title">REKAP DOKUMEN {{ strtoupper($categoryFilter ?? 'GEMBA WALK') }}</div>
                    <div style="font-size:12px; font-weight:bold; color:#0f172a; margin-top:2px;">PT. BEVANANDA MUSTIKA</div>
                    <div class="subtitle">Kategori: <strong>{{ $categoryFilter ?? 'Semua Jenis Gemba' }}</strong> • Total Dokumen: <strong>{{ $rows->count() }}</strong> • Dicetak pada: {{ $printedAt }} WIB</div>
                </td>
                <td style="width:85px; border:none; padding:0; text-align:right; vertical-align:middle; background:transparent;">
                    @if($k3Logo)
                        <img src="{{ $k3Logo }}" alt="K3" style="height:46px; width:auto;">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width: 30px;">No</th>
                <th style="width: 115px;">No Dokumen</th>
                <th style="width: 85px;">Jenis Gemba</th>
                <th style="width: 85px;">Tanggal</th>
                <th>Lokasi</th>
                <th>Auditor</th>
                <th class="text-center" style="width: 45px;">OK</th>
                <th class="text-center" style="width: 55px;">NOT OK</th>
                <th class="text-center" style="width: 45px;">N/A</th>
                <th class="text-center" style="width: 85px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $gw)
                @php
                    $badgeClass = match($gw->status) {
                        'approved' => 'badge-approved',
                        'pending' => 'badge-pending',
                        'rejected' => 'badge-rejected',
                        default => 'badge-draft',
                    };
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td><strong>{{ $gw->document_number }}</strong></td>
                    <td>{{ $gw->category_label }}</td>
                    <td>{{ optional($gw->inspection_date)->translatedFormat('d M Y') ?? '-' }}</td>
                    <td>{{ $gw->location?->name ?? '-' }}</td>
                    <td>{{ $gw->auditor?->name ?? '-' }}</td>
                    <td class="text-center">{{ $gw->ok_count }}</td>
                    <td class="text-center" style="color:#b91c1c; font-weight:bold;">{{ $gw->not_ok_count }}</td>
                    <td class="text-center">{{ $gw->na_count }}</td>
                    <td class="text-center"><span class="badge {{ $badgeClass }}">{{ $gw->status_label }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 16px; color: #64748b;">Tidak ada data dokumen Gemba Walk.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">Safety &amp; Environmental Cross Calendar — PT. Bevananda Mustika</div>
</body>
</html>
