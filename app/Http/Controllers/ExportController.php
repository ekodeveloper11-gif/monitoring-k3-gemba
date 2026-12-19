<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    /**
     * Ekspor data Kalender K3 & Lingkungan (CSV, Excel .xls, atau PDF .pdf).
     * Untuk hari dengan multi-kejadian, dicetak 1 baris per kejadian lengkap dengan kategori keparahan K3.
     */
    public function exportCalendar(Request $request): StreamedResponse|Response
    {
        $month = max(1, min(12, $request->integer('month') ?: now()->month));
        $year = max(2020, min(2099, $request->integer('year') ?: now()->year));
        $format = strtolower($request->string('format', 'csv')->toString());
        $departmentId = $request->integer('department_id');

        $departments = $departmentId
            ? Department::where('id', $departmentId)->get()
            : Department::active()->orderBy('code')->get();

        $daysInMonth = Carbon::createFromDate($year, $month, 1)->daysInMonth;
        $monthName = CalendarController::indonesianMonths()[$month] ?? (string) $month;

        $records = SafetyRecord::query()
            ->with(['department', 'creator', 'updater', 'incidents.creator', 'incidents.updater'])
            ->when($departmentId, fn ($q) => $q->where('department_id', $departmentId))
            ->forMonth($year, $month)
            ->get()
            ->keyBy(fn (SafetyRecord $r) => $r->department_id.'_'.$r->record_date->format('Y-m-d'));

        $rows = [];
        foreach ($departments as $dept) {
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::createFromDate($year, $month, $day);
                $key = $dept->id.'_'.$date->format('Y-m-d');
                /** @var SafetyRecord|null $record */
                $record = $records->get($key);

                if ($record && $record->incidents->isNotEmpty()) {
                    foreach ($record->incidents as $incident) {
                        $hasPhoto = ! empty($incident->photo_path);
                        $rows[] = [
                            'date' => $date->format('Y-m-d'),
                            'day_name' => $date->translatedFormat('l'),
                            'incident_time' => $incident->formatted_time ? $incident->formatted_time.' WIB' : '-',
                            'dept_code' => $dept->code,
                            'dept_name' => $dept->name,
                            'status_code' => $incident->category,
                            'status_label' => SafetyRecord::STATUS_META[$incident->category]['short_label'] ?? $incident->category,
                            'k3_category_code' => $incident->k3_category,
                            'k3_category_label' => $incident->k3_category_label ?: '-',
                            'location' => $incident->location ?: '-',
                            'notes' => $incident->notes ?: '-',
                            'photo_status' => $hasPhoto ? 'Ada Foto' : 'Tidak Ada',
                            'photo_url' => $incident->photo_url ?? '-',
                            'photo_path' => $incident->photo_path,
                            'created_by' => $incident->creator?->name ?? '-',
                            'updated_by' => $incident->updater?->name ?? '-',
                            'updated_at' => $incident->updated_at?->format('Y-m-d H:i:s') ?? '-',
                        ];
                    }
                } else {
                    $hasPhoto = ! empty($record?->photo_path);
                    $rows[] = [
                        'date' => $date->format('Y-m-d'),
                        'day_name' => $date->translatedFormat('l'),
                        'incident_time' => '-',
                        'dept_code' => $dept->code,
                        'dept_name' => $dept->name,
                        'status_code' => $record?->overall_status ?? 'empty',
                        'status_label' => $record ? $record->status_alert_label : 'Belum Diisi',
                        'k3_category_code' => null,
                        'k3_category_label' => '-',
                        'location' => '-',
                        'notes' => $record?->notes ?? '-',
                        'photo_status' => $hasPhoto ? 'Ada Foto' : '-',
                        'photo_url' => $record?->photo_url ?? '-',
                        'photo_path' => $record?->photo_path,
                        'created_by' => $record?->creator?->name ?? '-',
                        'updated_by' => $record?->updater?->name ?? '-',
                        'updated_at' => $record?->updated_at?->format('Y-m-d H:i:s') ?? '-',
                    ];
                }
            }
        }

        $deptSuffix = $departmentId && $departments->first()
            ? $departments->first()->code
            : 'SEMUA-DEPT';
        $baseFilename = sprintf('Laporan-K3-%s-%04d-%02d', $deptSuffix, $year, $month);
        $title = "Laporan Safety & Environmental Cross Calendar — {$monthName} {$year}";
        $subtitle = $deptSuffix === 'SEMUA-DEPT'
            ? 'Semua Departemen Aktif ('.$departments->count().' Departemen)'
            : $departments->first()->display_name;

        if ($format === 'pdf') {
            return $this->downloadPdf($baseFilename.'.pdf', $title, $subtitle, $rows, false);
        }

        if ($format === 'excel' || $format === 'xls') {
            return $this->downloadExcelHtml($baseFilename.'.xls', $title, $subtitle, $rows);
        }

        return $this->downloadCsv($baseFilename.'.csv', $rows);
    }

    /**
     * Ekspor Rekap Log Temuan — 1 baris per kejadian (safety_incidents) ke CSV, Excel, atau PDF.
     */
    public function exportFindings(Request $request): StreamedResponse|Response
    {
        $format = strtolower($request->string('format', 'csv')->toString());

        $query = SafetyIncident::query()
            ->select('safety_incidents.*')
            ->join('safety_records', 'safety_records.id', '=', 'safety_incidents.safety_record_id')
            ->with(['safetyRecord.department', 'creator', 'updater']);

        if ($request->filled('department_id')) {
            $query->where('safety_records.department_id', $request->integer('department_id'));
        }

        if ($request->filled('status') && in_array($request->string('status')->toString(), SafetyRecord::ISSUE_STATUSES, true)) {
            $query->where('safety_incidents.category', $request->string('status')->toString());
        }

        if ($request->filled('k3_category') && array_key_exists($request->string('k3_category')->toString(), SafetyIncident::K3_CATEGORIES)) {
            $query->where('safety_incidents.k3_category', $request->string('k3_category')->toString());
        }

        if ($request->filled('month')) {
            $query->whereMonth('safety_records.record_date', $request->integer('month'));
        }

        if ($request->filled('year')) {
            $query->whereYear('safety_records.record_date', $request->integer('year'));
        }

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(function ($q) use ($search) {
                $q->where('safety_incidents.notes', 'like', "%{$search}%")
                    ->orWhere('safety_incidents.location', 'like', "%{$search}%")
                    ->orWhereHas('safetyRecord.department', fn ($dq) => $dq->where('code', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"))
                    ->orWhereHas('creator', fn ($uq) => $uq->where('name', 'like', "%{$search}%"));
            });
        }

        $incidents = $query
            ->orderByDesc('safety_records.record_date')
            ->orderByDesc('safety_incidents.incident_time')
            ->orderByDesc('safety_incidents.id')
            ->get();

        $rows = $incidents->map(function (SafetyIncident $incident) {
            $record = $incident->safetyRecord;
            $dept = $record?->department;
            $hasPhoto = ! empty($incident->photo_path);

            return [
                'date' => $record?->record_date?->format('Y-m-d') ?? '-',
                'day_name' => $record?->record_date?->translatedFormat('l') ?? '-',
                'incident_time' => $incident->formatted_time ? $incident->formatted_time.' WIB' : '-',
                'dept_code' => $dept?->code ?? '-',
                'dept_name' => $dept?->name ?? '-',
                'status_code' => $incident->category,
                'status_label' => SafetyRecord::STATUS_META[$incident->category]['short_label'] ?? $incident->category,
                'k3_category_code' => $incident->k3_category,
                'k3_category_label' => $incident->k3_category_label ?: '-',
                'location' => $incident->location ?: '-',
                'notes' => $incident->notes ?: '-',
                'photo_status' => $hasPhoto ? 'Ada Foto' : 'Tidak Ada',
                'photo_url' => $incident->photo_url ?? '-',
                'photo_path' => $incident->photo_path,
                'created_by' => $incident->creator?->name ?? '-',
                'updated_by' => $incident->updater?->name ?? '-',
                'updated_at' => $incident->updated_at?->format('Y-m-d H:i:s') ?? '-',
            ];
        })->all();

        $baseFilename = 'Rekap-Kejadian-K3-Lingkungan-'.now()->format('Ymd-His');
        $title = 'Rekap Log Kejadian K3 & Lingkungan (Oranye & Merah)';
        $subtitle = 'PT. Bevananda Mustika';

        if ($format === 'pdf') {
            return $this->downloadPdf($baseFilename.'.pdf', $title, $subtitle, $rows, true);
        }

        if ($format === 'excel' || $format === 'xls') {
            return $this->downloadExcelHtml($baseFilename.'.xls', $title, $subtitle, $rows);
        }

        return $this->downloadCsv($baseFilename.'.csv', $rows);
    }

    /**
     * Stream CSV dengan UTF-8 BOM agar dibuka rapi di Microsoft Excel.
     */
    protected function downloadCsv(string $filename, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal',
                'Hari',
                'Jam Kejadian',
                'Kode Dept',
                'Nama Departemen',
                'Status / Jenis Isu',
                'Kategori K3 (Keparahan)',
                'Lokasi',
                'Catatan Kejadian',
                'Status Foto',
                'URL Foto Bukti',
                'Dibuat Oleh',
                'Diubah Terakhir Oleh',
                'Waktu Update',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['date'],
                    $row['day_name'],
                    $row['incident_time'],
                    $row['dept_code'],
                    $row['dept_name'],
                    $row['status_label'],
                    $row['k3_category_label'],
                    $row['location'],
                    $row['notes'],
                    $row['photo_status'],
                    $row['photo_url'],
                    $row['created_by'],
                    $row['updated_by'],
                    $row['updated_at'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Ekspor format Excel (.xls) berbasis HTML Table dengan warna status otomatis.
     */
    protected function downloadExcelHtml(string $filename, string $title, string $subtitle, array $rows): Response
    {
        $html = view('exports.safety_excel', [
            'title' => $title,
            'subtitle' => $subtitle,
            'generatedAt' => now()->translatedFormat('d F Y H:i').' WIB',
            'rows' => $rows,
        ])->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Ekspor format PDF (.pdf) siap cetak / Rapat Tinjauan Manajemen (RTM) menggunakan DomPDF.
     */
    protected function downloadPdf(
        string $filename,
        string $title,
        string $subtitle,
        array $rows,
        bool $isFindingsReport
    ): Response {
        $summary = [
            'ok' => 0,
            'env_issue' => 0,
            'k3_issue' => 0,
            'empty' => 0,
            'k3_breakdown' => array_fill_keys(array_keys(SafetyIncident::K3_CATEGORIES), 0),
        ];

        $preparedRows = [];
        foreach ($rows as $row) {
            $code = $row['status_code'] ?? 'empty';
            if (isset($summary[$code])) {
                $summary[$code]++;
            }

            $k3Code = $row['k3_category_code'] ?? null;
            if ($k3Code && isset($summary['k3_breakdown'][$k3Code])) {
                $summary['k3_breakdown'][$k3Code]++;
            }

            // Embed thumbnail foto base64 khusus untuk Laporan Log Temuan agar foto bukti tampil langsung di PDF
            $row['photo_data_uri'] = null;
            if ($isFindingsReport && ! empty($row['photo_path']) && Storage::disk('public')->exists($row['photo_path'])) {
                $fullPath = Storage::disk('public')->path($row['photo_path']);
                if (is_file($fullPath) && filesize($fullPath) <= 4 * 1024 * 1024) {
                    $mime = mime_content_type($fullPath) ?: 'image/jpeg';
                    $row['photo_data_uri'] = 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($fullPath));
                }
            }

            $preparedRows[] = $row;
        }

        $pdf = Pdf::loadView('exports.safety_pdf', [
            'title' => $title,
            'subtitle' => $subtitle,
            'generatedAt' => now()->translatedFormat('d F Y H:i').' WIB',
            'rows' => $preparedRows,
            'summary' => $summary,
            'k3Categories' => SafetyIncident::K3_CATEGORIES,
            'isFindingsReport' => $isFindingsReport,
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }
}
