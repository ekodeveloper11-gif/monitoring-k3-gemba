<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.35;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #1e3a8a;
            margin-bottom: 10px;
            padding-bottom: 6px;
        }
        .header-table td {
            border: none;
            padding: 2px 0;
            vertical-align: bottom;
        }
        .company-name {
            font-size: 13px;
            font-weight: bold;
            color: #1e3a8a;
            letter-spacing: 0.3px;
        }
        .doc-title {
            font-size: 11.5px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }
        .doc-meta {
            font-size: 8.5px;
            color: #475569;
            margin-top: 2px;
        }
        .iso-badge {
            display: inline-block;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
        }
        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .summary-card {
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 8px;
            background: #f8fafc;
            text-align: center;
        }
        .summary-label {
            font-size: 7.5px;
            text-transform: uppercase;
            font-weight: bold;
            color: #64748b;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            margin-top: 2px;
        }
        .val-ok { color: #15803d; }
        .val-env { color: #c2410c; }
        .val-k3 { color: #b91c1c; }
        .val-empty { color: #475569; }

        .severity-bar {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }
        .severity-bar td {
            border: 1px solid #fecaca;
            padding: 4px 6px;
            font-size: 8px;
            text-align: center;
        }
        .severity-title {
            background: #991b1b;
            color: #ffffff;
            font-weight: bold;
            text-align: left !important;
            width: 16%;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }
        table.data-table thead th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            text-align: left;
        }
        table.data-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-env_issue { background: #ffedd5; color: #9a3412; }
        .badge-k3_issue { background: #fee2e2; color: #991b1b; }
        .badge-empty { background: #f1f5f9; color: #64748b; }
        .badge-k3-cat {
            display: inline-block;
            background: #b91c1c;
            color: #ffffff;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }
        .thumb {
            width: 56px;
            height: 44px;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
        }
        .sign-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .sign-table td {
            width: 33.33%;
            text-align: center;
            font-size: 8.5px;
            padding: 6px;
            border: 1px solid #e2e8f0;
        }
        .sign-space {
            height: 42px;
        }
        .empty-row {
            text-align: center;
            padding: 18px !important;
            color: #64748b;
        }
    </style>
</head>
<body>
    <!-- Kop Dokumen -->
    <table class="header-table">
        <tr>
            <td style="width: 72%;">
                <div class="company-name">PT. BEVANANDA MUSTIKA</div>
                <div class="doc-title">{{ $title }}</div>
                <div class="doc-meta">{{ $subtitle }} &bull; Dicetak pada: {{ $generatedAt }}</div>
            </td>
            <td style="width: 28%; text-align: right;">
                <span class="iso-badge">ISO 45001 &amp; ISO 14001</span>
                <div class="doc-meta" style="margin-top: 4px;">Dokumen Monitoring K3 &amp; Lingkungan</div>
            </td>
        </tr>
    </table>

    <!-- Ringkasan KPI -->
    <table class="summary-table">
        <tr>
            @if(! $isFindingsReport)
                <td class="summary-card">
                    <div class="summary-label">Hari OK (Hijau)</div>
                    <div class="summary-value val-ok">{{ $summary['ok'] }}</div>
                </td>
            @endif
            <td class="summary-card">
                <div class="summary-label">Isu Lingkungan (Oranye)</div>
                <div class="summary-value val-env">{{ $summary['env_issue'] }}</div>
            </td>
            <td class="summary-card">
                <div class="summary-label">Isu K3 (Merah)</div>
                <div class="summary-value val-k3">{{ $summary['k3_issue'] }}</div>
            </td>
            @if(! $isFindingsReport)
                <td class="summary-card">
                    <div class="summary-label">Belum Diisi</div>
                    <div class="summary-value val-empty">{{ $summary['empty'] }}</div>
                </td>
            @else
                <td class="summary-card">
                    <div class="summary-label">Total Kejadian Tercatat</div>
                    <div class="summary-value">{{ count($rows) }}</div>
                </td>
            @endif
        </tr>
    </table>

    <!-- Rekap Tingkat Keparahan K3 -->
    <table class="severity-bar">
        <tr>
            <td class="severity-title">Rekap Kategori K3:</td>
            @foreach($k3Categories as $code => $label)
                <td>
                    <strong>{{ $label }}:</strong>
                    <span style="color: {{ ($summary['k3_breakdown'][$code] ?? 0) > 0 ? '#b91c1c' : '#64748b' }}; font-weight: bold;">
                        {{ $summary['k3_breakdown'][$code] ?? 0 }}
                    </span>
                </td>
            @endforeach
        </tr>
    </table>

    <!-- Tabel Data -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 9%;">Tanggal &amp; Jam</th>
                <th style="width: 11%;">Departemen</th>
                <th style="width: 11%;">Status / Jenis</th>
                <th style="width: 12%;">Kategori K3</th>
                <th style="width: 11%;">Lokasi</th>
                <th style="width: {{ $isFindingsReport ? '23%' : '27%' }};">Catatan Kejadian</th>
                @if($isFindingsReport)
                    <th style="width: 9%;">Foto Bukti</th>
                @else
                    <th style="width: 6%;">Foto</th>
                @endif
                <th style="width: 11%;">Pelapor</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td style="text-align: center;">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $row['date'] }}</strong><br>
                        <span style="color: #64748b; font-size: 8px;">{{ $row['day_name'] }}</span>
                        @if($row['incident_time'] !== '-')
                            <br><span style="font-weight: bold; font-size: 8px;">{{ $row['incident_time'] }}</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $row['dept_code'] }}</strong><br>
                        <span style="color: #475569; font-size: 8px;">{{ $row['dept_name'] }}</span>
                    </td>
                    <td>
                        <span class="badge badge-{{ $row['status_code'] }}">{{ $row['status_label'] }}</span>
                    </td>
                    <td>
                        @if($row['k3_category_label'] !== '-')
                            <span class="badge-k3-cat">{{ $row['k3_category_label'] }}</span>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                    <td>{{ $row['location'] }}</td>
                    <td>{{ $row['notes'] }}</td>
                    <td style="text-align: center;">
                        @if($isFindingsReport && ! empty($row['photo_data_uri']))
                            <img src="{{ $row['photo_data_uri'] }}" alt="Bukti" class="thumb">
                        @else
                            {{ $row['photo_status'] }}
                        @endif
                    </td>
                    <td>
                        {{ $row['created_by'] }}
                        @if($row['updated_at'] !== '-')
                            <br><span style="color: #64748b; font-size: 7.5px;">{{ $row['updated_at'] }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty-row">Tidak ada data pada periode/filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Kolom Pengesahan ISO / RTM -->
    <table class="sign-table">
        <tr>
            <td>
                <strong>Disiapkan Oleh,</strong>
                <div class="sign-space"></div>
                <div>( PIC Departemen / Tim K3 )</div>
            </td>
            <td>
                <strong>Diperiksa Oleh,</strong>
                <div class="sign-space"></div>
                <div>( Management Representative / MR )</div>
            </td>
            <td>
                <strong>Disetujui Oleh,</strong>
                <div class="sign-space"></div>
                <div>( Pimpinan / Manajemen )</div>
            </td>
        </tr>
    </table>
</body>
</html>
