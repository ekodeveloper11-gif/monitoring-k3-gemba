<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
        th { background-color: #1e3a8a; color: #ffffff; font-weight: bold; text-align: left; }
        .title { font-size: 16px; font-weight: bold; margin-bottom: 4px; }
        .meta { font-size: 11px; color: #475569; margin-bottom: 12px; }
        .status-ok { background-color: #dcfce7; color: #166534; font-weight: bold; }
        .status-env_issue { background-color: #ffedd5; color: #9a3412; font-weight: bold; }
        .status-k3_issue { background-color: #fee2e2; color: #991b1b; font-weight: bold; }
        .status-empty { background-color: #f1f5f9; color: #64748b; }
    </style>
</head>
<body>
    <div class="title">{{ $title }}</div>
    <div class="meta">
        PT. Bevananda Mustika | {{ $subtitle }} | Diekspor pada: {{ $generatedAt }}
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Hari</th>
                <th>Jam Kejadian</th>
                <th>Kode Dept</th>
                <th>Nama Departemen</th>
                <th>Status / Jenis Isu</th>
                <th>Kategori K3 (Keparahan)</th>
                <th>Lokasi</th>
                <th>Catatan Kejadian</th>
                <th>Status Foto</th>
                <th>URL Foto Bukti</th>
                <th>Dibuat Oleh</th>
                <th>Diubah Terakhir Oleh</th>
                <th>Waktu Update</th>
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row['date'] }}</td>
                    <td>{{ $row['day_name'] }}</td>
                    <td>{{ $row['incident_time'] }}</td>
                    <td>{{ $row['dept_code'] }}</td>
                    <td>{{ $row['dept_name'] }}</td>
                    <td class="status-{{ $row['status_code'] }}">{{ $row['status_label'] }}</td>
                    <td>{{ $row['k3_category_label'] }}</td>
                    <td>{{ $row['location'] }}</td>
                    <td>{{ $row['notes'] }}</td>
                    <td>{{ $row['photo_status'] }}</td>
                    <td>{{ $row['photo_url'] }}</td>
                    <td>{{ $row['created_by'] }}</td>
                    <td>{{ $row['updated_by'] }}</td>
                    <td>{{ $row['updated_at'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
