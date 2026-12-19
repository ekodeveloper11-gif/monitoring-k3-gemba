<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jadwal Gemba Walk</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9px; color: #1e293b; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .subtitle { font-size: 9.5px; color: #475569; margin-top: 2px; }
        table.matrix { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.matrix th, table.matrix td { border: 1px solid #cbd5e1; padding: 4px 5px; }
        table.matrix th { background: #1e3a8a; color: #ffffff; font-size: 8.5px; }
        .text-center { text-align: center; }
        .v-mark { font-weight: bold; color: #047857; font-size: 10px; }
        .done { color: #047857; font-weight: bold; }
        .pending { color: #b91c1c; font-weight: bold; }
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
        <table style="width:100%; border-collapse:collapse;">
            <tr>
                <td style="width:85px; text-align:left; vertical-align:middle;">
                    @if($bevaLogo)<img src="{{ $bevaLogo }}" style="height:44px;">@endif
                </td>
                <td style="text-align:center; vertical-align:middle;">
                    <div class="title">JADWAL GEMBA WALK — {{ strtoupper($monthLabel) }} {{ $year }}</div>
                    <div style="font-size:11.5px; font-weight:bold; color:#0f172a; margin-top:2px;">PT. BEVANANDA MUSTIKA</div>
                    <div class="subtitle">Dicetak pada: {{ $printedAt }} WIB</div>
                </td>
                <td style="width:85px; text-align:right; vertical-align:middle;">
                    @if($k3Logo)<img src="{{ $k3Logo }}" style="height:44px;">@endif
                </td>
            </tr>
        </table>
    </div>

    <table class="matrix">
        <thead>
            <tr>
                <th class="text-center" style="width:24px;">No</th>
                <th>Auditor</th>
                <th style="width:70px;">Jenis</th>
                <th>Kriteria Pemeriksaan</th>
                @foreach($locations as $loc)
                    <th class="text-center">{{ $loc->name }}</th>
                @endforeach
                <th class="text-center" style="width:55px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($schedules as $i => $sc)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $sc->auditor?->name ?? '-' }}</td>
                    <td>{{ $sc->category_label }}</td>
                    <td>{{ $sc->template?->title ?? '-' }}</td>
                    @foreach($locations as $loc)
                        <td class="text-center">
                            @if((int) $sc->gemba_location_id === (int) $loc->id)
                                <span class="v-mark">V</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="text-center {{ $sc->status === 'completed' ? 'done' : 'pending' }}">
                        {{ $sc->status === 'completed' ? 'TRUE' : 'FALSE' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + $locations->count() }}" class="text-center" style="padding:14px;">Belum ada jadwal Gemba.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
