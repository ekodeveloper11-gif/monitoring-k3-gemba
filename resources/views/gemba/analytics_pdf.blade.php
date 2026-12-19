<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Statistik Gemba Walk K3</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 9.5px; color: #1e293b; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 6px; margin-bottom: 10px; }
        .title { font-size: 14px; font-weight: bold; color: #1e3a8a; }
        .subtitle { font-size: 9.5px; color: #475569; margin-top: 2px; }
        .kpi-table { width: 100%; border-collapse: separate; border-spacing: 6px 0; margin: 8px -6px 12px -6px; }
        .kpi-cell { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px; background: #f8fafc; width: 25%; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #64748b; font-weight: bold; }
        .kpi-value { font-size: 16px; font-weight: bold; color: #1e3a8a; margin-top: 2px; }
        .kpi-sub { font-size: 8px; color: #475569; margin-top: 2px; }
        h4 { font-size: 10.5px; color: #1e3a8a; margin: 10px 0 4px 0; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        table.data th { background: #1e3a8a; color: #ffffff; font-size: 8.5px; }
        .text-center { text-align: center; }
        .grid-2 { width: 100%; border-collapse: collapse; }
        .grid-2 > tbody > tr > td { width: 50%; vertical-align: top; padding-right: 8px; }
        .grid-2 > tbody > tr > td:last-child { padding-right: 0; padding-left: 8px; }
        .done { color: #047857; font-weight: bold; }
        .not-done { color: #b91c1c; font-weight: bold; }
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
                <td style="width:85px; border:none; padding:0; text-align:left; vertical-align:middle;">
                    @if($bevaLogo)
                        <img src="{{ $bevaLogo }}" alt="Bevananda" style="height:44px; width:auto;">
                    @endif
                </td>
                <td style="border:none; padding:0 10px; text-align:center; vertical-align:middle;">
                    <div class="title">LAPORAN STATISTIK GEMBA WALK K3</div>
                    <div style="font-size:11.5px; font-weight:bold; color:#0f172a; margin-top:2px;">PT. BEVANANDA MUSTIKA</div>
                    <div class="subtitle">
                        Periode: <strong>{{ $monthLabel }} {{ $year }}</strong> •
                        Lokasi: <strong>{{ $locationName }}</strong> •
                        Dicetak: {{ $printedAt }} WIB
                    </div>
                </td>
                <td style="width:85px; border:none; padding:0; text-align:right; vertical-align:middle;">
                    @if($k3Logo)
                        <img src="{{ $k3Logo }}" alt="K3" style="height:44px; width:auto;">
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Jumlah Gemba</div>
                <div class="kpi-value">{{ $data['kpi']['total_gemba'] }}</div>
                <div class="kpi-sub">Dokumen inspeksi</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">% Gemba (Partisipasi)</div>
                <div class="kpi-value" style="color:#047857;">{{ $data['kpi']['gemba_percent'] }}%</div>
                <div class="kpi-sub">Sudah: {{ $data['kpi']['users_done_count'] }} • Belum: {{ $data['kpi']['users_not_done_count'] }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Temuan (NOT OK)</div>
                <div class="kpi-value" style="color:#d97706;">{{ $data['kpi']['total_findings'] }}</div>
                <div class="kpi-sub">Selesai: {{ $data['kpi']['closed_count'] }} • Approved: {{ $data['kpi']['approved_count'] }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">% Closing Gemba</div>
                <div class="kpi-value" style="color:#4338ca;">{{ $data['kpi']['closing_percent'] }}%</div>
                <div class="kpi-sub">Approved: {{ $data['kpi']['approved_percent'] }}%</div>
            </td>
        </tr>
    </table>

    <table class="grid-2">
        <tr>
            <td>
                <h4>1. Rekap per Jenis Gemba</h4>
                <table class="data">
                    <thead><tr><th>Jenis Gemba</th><th class="text-center">Dokumen</th><th class="text-center">NOT OK</th><th class="text-center">% Closing</th></tr></thead>
                    <tbody>
                        @foreach($data['by_category'] as $cat)
                            <tr>
                                <td><strong>{{ $cat['label'] }}</strong></td>
                                <td class="text-center">{{ $cat['total_gemba'] }}</td>
                                <td class="text-center">{{ $cat['total_findings'] }}</td>
                                <td class="text-center">{{ $cat['closing_percent'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h4>2. Tren Gemba per Bulan ({{ $year }})</h4>
                <table class="data">
                    <thead>
                        <tr>
                            @foreach($data['monthly_trend']['labels'] as $lbl)
                                <th class="text-center">{{ $lbl }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            @foreach($data['monthly_trend']['values'] as $val)
                                <td class="text-center">{{ $val }}</td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>

                <h4>2. Status Closing Gemba</h4>
                <table class="data">
                    <thead><tr><th>Status</th><th class="text-center">Jumlah</th></tr></thead>
                    <tbody>
                        @foreach($data['closing_status']['labels'] as $i => $lbl)
                            <tr>
                                <td>{{ $lbl }}</td>
                                <td class="text-center">{{ $data['closing_status']['values'][$i] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <h4>3. Gemba per Departemen</h4>
                <table class="data">
                    <thead><tr><th>Departemen</th><th class="text-center">Jumlah Gemba</th></tr></thead>
                    <tbody>
                        @forelse($data['by_department']['labels'] as $i => $lbl)
                            <tr>
                                <td>{{ $lbl }}</td>
                                <td class="text-center">{{ $data['by_department']['values'][$i] ?? 0 }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center">Belum ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td>
                <h4>4. Gemba per User (Sudah: {{ $data['kpi']['users_done_count'] }} • Belum: {{ $data['kpi']['users_not_done_count'] }})</h4>
                <table class="data">
                    <thead><tr><th>Nama User</th><th class="text-center">Jumlah</th><th class="text-center">Status</th></tr></thead>
                    <tbody>
                        @forelse($data['by_user']['labels'] as $i => $lbl)
                            @php $val = $data['by_user']['values'][$i] ?? 0; @endphp
                            <tr>
                                <td>{{ $lbl }}</td>
                                <td class="text-center">{{ $val }}</td>
                                <td class="text-center {{ $val > 0 ? 'done' : 'not-done' }}">
                                    {{ $val > 0 ? 'Sudah Gemba' : 'Belum Gemba' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center">Tidak ada data user</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
