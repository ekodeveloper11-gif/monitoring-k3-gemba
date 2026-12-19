<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kecelakaan Kerja — {{ $report->report_number }}</title>
    <style>
        @page {
            margin: 12mm 12mm 14mm 12mm;
        }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 9px;
            color: #0f172a;
            line-height: 1.35;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-table {
            border-bottom: 2px solid #0f172a;
            margin-bottom: 6px;
        }
        .kop-table td {
            border: none;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .kop-title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            color: #000000;
            letter-spacing: 0.6px;
            line-height: 1.25;
        }
        .kop-subtitle {
            font-size: 14.5px;
            font-weight: bold;
            text-align: center;
            color: #000000;
            letter-spacing: 0.6px;
            line-height: 1.25;
            margin-top: 2px;
        }
        .kop-form-code {
            font-size: 10px;
            font-weight: bold;
            color: #000000;
            text-align: right;
            padding-top: 2px;
        }
        .kop-meta {
            font-size: 8px;
            color: #334155;
            line-height: 1.4;
        }
        .sec-header {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            font-size: 8.5px;
            padding: 4px 7px;
            text-transform: uppercase;
            margin-top: 7px;
            border: 1px solid #1e3a8a;
        }
        .box-table td {
            border: 1px solid #64748b;
            padding: 4px 6px;
            vertical-align: top;
        }
        .lbl {
            width: 22%;
            font-weight: bold;
            background-color: #f8fafc;
            color: #334155;
        }
        .chk {
            display: inline-block;
            width: 11px;
            height: 11px;
            line-height: 11px;
            text-align: center;
            border: 1px solid #0f172a;
            font-size: 9px;
            font-weight: bold;
            margin-right: 4px;
            vertical-align: middle;
        }
        .chk-active {
            background-color: #1e3a8a;
            color: #ffffff;
        }
        .chk-danger {
            background-color: #b91c1c;
            border-color: #b91c1c;
            color: #ffffff;
        }
        .cat-desc {
            font-size: 7.5px;
            color: #475569;
            margin-left: 17px;
        }
        .narrative-box {
            border: 1px solid #64748b;
            border-top: none;
            padding: 6px 8px;
            min-height: 50px;
            white-space: pre-line;
        }
        .photo-wrap {
            border: 1px solid #64748b;
            border-top: none;
            padding: 8px;
            text-align: center;
            page-break-inside: avoid;
        }
        .photo-wrap img {
            max-width: 280px;
            max-height: 165px;
            border: 1px solid #cbd5e1;
        }
        .sign-wrap {
            margin-top: 10px;
            page-break-inside: avoid;
        }
        .sign-date {
            text-align: right;
            font-size: 8.5px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .sign-table td {
            width: 33.33%;
            border: 1px solid #64748b;
            text-align: center;
            padding: 5px;
            vertical-align: top;
        }
        .sign-space {
            height: 44px;
        }
        .footer-p2k3 {
            margin-top: 8px;
            border: 1px solid #f59e0b;
            background-color: #fffbeb;
            padding: 5px 8px;
            font-size: 8px;
            color: #78350f;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    <!-- KOP FORM RESMI BM-F-WM-12 R02 -->
    @php
        $logoBevananda = public_path('images/logo-bevananda.png');
        $logoK3 = public_path('images/logo-k3.jpg');
    @endphp
    <table class="kop-table">
        <tr>
            <td style="width: 18%; text-align: center;">
                @if(file_exists($logoBevananda))
                    <img src="{{ $logoBevananda }}" alt="BM Bevananda" style="max-height: 54px; max-width: 95px;">
                @else
                    <strong style="font-size: 12px; color: #b91c1c;">BM BEVANANDA</strong>
                @endif
            </td>
            <td style="width: 64%; text-align: center;">
                <div class="kop-title">LAPORAN KECELAKAAN KERJA</div>
                <div class="kop-subtitle">PT. BEVANANDA MUSTIKA</div>
            </td>
            <td style="width: 18%; text-align: center;">
                @if(file_exists($logoK3))
                    <img src="{{ $logoK3 }}" alt="Logo K3" style="max-height: 56px; max-width: 95px;">
                @endif
            </td>
        </tr>
        <tr>
            <td colspan="2" class="kop-meta" style="padding-top: 2px; padding-bottom: 5px;">
                <strong>No. Laporan:</strong> {{ $report->report_number }}
                &nbsp;&bull;&nbsp;
                <strong>Tgl. Laporan:</strong> {{ $report->report_date->translatedFormat('d F Y') }}
            </td>
            <td class="kop-form-code" style="padding-top: 2px; padding-bottom: 5px;">
                BM-F-WM-12 R02
            </td>
        </tr>
    </table>

    <!-- A. KLASIFIKASI KECELAKAAN KERJA -->
    <div class="sec-header">A. Klasifikasi Kecelakaan Kerja</div>
    <table class="box-table">
        <tr>
            @foreach($classifications as $code => $label)
                <td style="width: 50%;">
                    <span class="chk {{ $report->accident_classification === $code ? 'chk-active' : '' }}">
                        {{ $report->accident_classification === $code ? '✓' : ' ' }}
                    </span>
                    <strong>{{ $label }}</strong>
                </td>
            @endforeach
        </tr>
    </table>

    <!-- B. KATEGORI KECELAKAAN KERJA -->
    <div class="sec-header">B. Kategori Kecelakaan Kerja</div>
    <table class="box-table">
        @php $catChunks = array_chunk($categories, 2, true); @endphp
        @foreach($catChunks as $rowCats)
            <tr>
                @foreach($rowCats as $code => $meta)
                    <td style="width: 50%;">
                        <div>
                            <span class="chk {{ $report->accident_category === $code ? 'chk-danger' : '' }}">
                                {{ $report->accident_category === $code ? '✓' : ' ' }}
                            </span>
                            <strong>{{ $meta['label'] }}</strong>
                        </div>
                        <div class="cat-desc">{{ $meta['description'] }}</div>
                    </td>
                @endforeach
            </tr>
        @endforeach
    </table>

    <!-- C. KETERANGAN TENAGA KERJA PENDERITA -->
    <div class="sec-header">C. Keterangan Tenaga Kerja Penderita</div>
    <table class="box-table">
        <tr>
            <td class="lbl">Nama Lengkap</td>
            <td style="width: 28%;"><strong>{{ $report->victim_name }}</strong></td>
            <td class="lbl">Tanggal Lahir</td>
            <td style="width: 28%;">{{ $report->victim_birth_date?->translatedFormat('d F Y') ?? '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Jenis Kelamin</td>
            <td>{{ $report->gender_label }}</td>
            <td class="lbl">Departemen</td>
            <td>{{ $report->department?->code }} — {{ $report->department?->name }}</td>
        </tr>
        <tr>
            <td class="lbl">Jabatan</td>
            <td>{{ $report->victim_position }}</td>
            <td class="lbl">Status Kepegawaian</td>
            <td>{{ $report->employment_status_label }}</td>
        </tr>
    </table>

    <!-- D. TEMPAT DAN WAKTU TERJADINYA KECELAKAAN -->
    <div class="sec-header">D. Tempat dan Waktu Terjadinya Kecelakaan</div>
    <table class="box-table">
        <tr>
            <td class="lbl">Tempat / Area</td>
            <td style="width: 28%;"><strong>{{ $report->area_location }}</strong></td>
            <td class="lbl">Tanggal / Jam</td>
            <td style="width: 28%;">{{ $report->incident_date->translatedFormat('d F Y') }} &bull; {{ $report->formatted_incident_time }} WIB</td>
        </tr>
        <tr>
            <td class="lbl">Shift Kerja</td>
            <td>{{ $report->shift ? 'Shift ' . $report->shift : '-' }}</td>
            <td class="lbl">Bagian Cidera</td>
            <td>{{ $report->injured_body_part ?: '-' }}</td>
        </tr>
        <tr>
            <td class="lbl">Korban Memakai APD</td>
            <td>
                <span class="chk {{ $report->using_ppe ? 'chk-active' : '' }}">{{ $report->using_ppe ? '✓' : ' ' }}</span> Ya
                &nbsp;&nbsp;&nbsp;
                <span class="chk {{ ! $report->using_ppe ? 'chk-danger' : '' }}">{{ ! $report->using_ppe ? '✓' : ' ' }}</span> Tidak
            </td>
            <td class="lbl">Alasan Tidak Memakai APD</td>
            <td>{{ $report->using_ppe ? '-' : ($report->no_ppe_reason ?: '-') }}</td>
        </tr>
        <tr>
            <td class="lbl">Waktu yang Hilang</td>
            <td>{{ $report->formatted_lost_time }}</td>
            <td class="lbl">Estimasi Kerugian</td>
            <td><strong>{{ $report->formatted_estimated_loss }}</strong></td>
        </tr>
        <tr>
            <td class="lbl">Property / Barang Rusak</td>
            <td colspan="3">{{ $report->damaged_property ?: '-' }}</td>
        </tr>
    </table>

    <!-- E. KRONOLOGI & PENYEBAB UTAMA -->
    <div class="sec-header">E. Kronologi &amp; Penyebab Utama</div>
    <div class="narrative-box">{{ $report->chronology_and_root_cause }}</div>

    <!-- F. TINDAKAN PERBAIKAN DAN PENCEGAHAN -->
    <div class="sec-header">F. Tindakan Perbaikan dan Pencegahan</div>
    <table class="box-table">
        <tr>
            <td class="lbl" style="width: 50%; text-align: center;">Tindakan Perbaikan (Corrective Action)</td>
            <td class="lbl" style="width: 50%; text-align: center;">Tindakan Pencegahan (Preventive Action)</td>
        </tr>
        <tr>
            <td style="height: 46px; white-space: pre-line;">{{ $report->corrective_action ?: '-' }}</td>
            <td style="height: 46px; white-space: pre-line;">{{ $report->preventive_action ?: '-' }}</td>
        </tr>
    </table>

    <!-- G. SAKSI -->
    <div class="sec-header">G. Saksi</div>
    <table class="box-table">
        <tr>
            <td style="width: 33.33%;"><strong>1.</strong> {{ $report->witness_1 ?: '-' }}</td>
            <td style="width: 33.33%;"><strong>2.</strong> {{ $report->witness_2 ?: '-' }}</td>
            <td style="width: 33.33%;"><strong>3.</strong> {{ $report->witness_3 ?: '-' }}</td>
        </tr>
    </table>

    <!-- LAMPIRAN FOTO (MENDUKUNG MULTI-FOTO) -->
    @if(! empty($photoDataUris))
        <div class="sec-header">Lampiran Foto Bukti / Sketsa Kejadian ({{ count($photoDataUris) }} Foto)</div>
        <div class="photo-wrap">
            <table style="width: 100%; border-collapse: collapse;">
                @foreach(array_chunk($photoDataUris, 2) as $rowIdx => $photoRow)
                    <tr>
                        @foreach($photoRow as $colIdx => $uri)
                            <td style="border: none; padding: 4px; text-align: center; width: {{ count($photoRow) === 1 ? '100%' : '50%' }};">
                                <img src="{{ $uri }}" alt="Lampiran Foto {{ ($rowIdx * 2) + $colIdx + 1 }}" style="max-width: {{ count($photoRow) === 1 ? '280px' : '220px' }}; max-height: 155px; border: 1px solid #cbd5e1;">
                                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">Foto #{{ ($rowIdx * 2) + $colIdx + 1 }}</div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <!-- PENGESAHAN & 3 KOTAK TANDA TANGAN -->
    <div class="sign-wrap">
        <div class="sign-date">{{ $report->report_city }}, {{ $report->report_date->translatedFormat('d F Y') }}</div>
        <table class="sign-table">
            <tr>
                <td>
                    <strong>Pelapor,</strong>
                    <div class="sign-space"></div>
                    <div><strong>( {{ $report->reporter_name ?: ($report->creator?->name ?: '.................................') }} )</strong></div>
                </td>
                <td>
                    <strong>Atasan,</strong>
                    <div class="sign-space"></div>
                    <div><strong>( {{ $report->supervisor_name ?: '.................................' }} )</strong></div>
                </td>
                <td>
                    <strong>Komite K3,</strong>
                    @php $ttdKomiteK3 = public_path('images/ttd-sabik-kurniawan.png'); @endphp
                    <div class="sign-space" style="height: 46px; line-height: 46px; text-align: center;">
                        @if(file_exists($ttdKomiteK3))
                            <img src="{{ $ttdKomiteK3 }}" alt="TTD Komite K3" style="max-height: 44px; max-width: 130px; vertical-align: middle;">
                        @endif
                    </div>
                    <div><strong>( {{ $report->p2k3_reviewer_name ?: 'Sabik Kurniawan' }} )</strong></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- CATATAN KONTAK DARURAT KOMITE K3 -->
    <div class="footer-p2k3">
        <strong>Kontak Darurat Komite K3 PT. Bevananda Mustika:</strong>
        @foreach($p2k3Contacts as $idx => $contact)
            {{ $contact['name'] }} ({{ $contact['phone'] }}){{ $idx < count($p2k3Contacts) - 1 ? '  |  ' : '' }}
        @endforeach
    </div>
</body>
</html>
