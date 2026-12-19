<?php

namespace App\Notifications;

use App\Models\AccidentReport;
use App\Models\NotificationSetting;
use App\Models\User;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class AccidentReportNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public AccidentReport $report,
        public User $reporter
    ) {
        $this->report->loadMissing('department');
    }

    /**
     * Tentukan channel aktif (In-App, Email, WhatsApp) berdasarkan Pengaturan Notifikasi.
     */
    public function via(object $notifiable): array
    {
        $settings = NotificationSetting::current();
        $channels = [];

        if ($settings->in_app_enabled) {
            $channels[] = 'database';
        }

        if ($settings->email_enabled && ! empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        if ($settings->whatsapp_enabled && ! empty($notifiable->phone)) {
            $channels[] = WhatsAppChannel::class;
        }

        return $channels;
    }

    /**
     * Channel Email (MailMessage) lengkap dengan data A–G dan lampiran seluruh foto bukti.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $dept = $this->report->department;
        $detailUrl = route('accident-reports.show', $this->report);
        $pdfUrl = route('accident-reports.print', ['accidentReport' => $this->report, 'download' => 1]);
        $apdText = $this->report->using_ppe
            ? 'Ya'
            : 'Tidak'.($this->report->no_ppe_reason ? " (Alasan: {$this->report->no_ppe_reason})" : '');

        $mail = (new MailMessage)
            ->priority(1)
            ->subject("[LAPORAN KECELAKAAN KERJA | {$this->report->category_label}] {$dept?->code} - {$this->report->victim_name} ({$this->report->report_number})")
            ->greeting("Halo {$notifiable->name},")
            ->line('Terdapat Laporan Kecelakaan Kerja (BM-F-WM-12 R02) baru yang tercatat pada sistem Monitoring K3 & Lingkungan PT. Bevananda Mustika:')
            ->line("**No. Laporan:** {$this->report->report_number}")
            ->line("**Klasifikasi:** {$this->report->classification_label}")
            ->line("**Kategori / Keparahan:** {$this->report->category_label}")
            ->line("**Korban:** {$this->report->victim_name} ({$this->report->victim_position})")
            ->line("**Departemen:** {$dept?->code} - {$dept?->name}")
            ->line("**Tanggal & Jam:** {$this->report->incident_date->translatedFormat('l, d F Y')} pukul {$this->report->formatted_incident_time} WIB".($this->report->shift ? " (Shift {$this->report->shift})" : ''))
            ->line("**Lokasi / Area:** {$this->report->area_location}")
            ->line('**Bagian Cidera:** '.($this->report->injured_body_part ?: '-'))
            ->line("**Memakai APD:** {$apdText}")
            ->line('**Waktu Hilang:** '.$this->report->formatted_lost_time)
            ->line('**Estimasi Kerugian:** '.$this->report->formatted_estimated_loss)
            ->line("**Kronologi & Penyebab Utama:** {$this->report->chronology_and_root_cause}")
            ->line("**Pelapor:** {$this->report->reporter_name}");

        $photoUrls = $this->report->photo_urls;
        if (! empty($photoUrls)) {
            $mail->line('**Jumlah Lampiran Foto:** '.count($photoUrls).' foto');
        }

        $mail->action('Lihat Detail Laporan Kecelakaan Kerja', $detailUrl)
            ->line("Unduh Formulir PDF (BM-F-WM-12 R02): {$pdfUrl}")
            ->salutation('Hormat kami, Sistem Monitoring K3 & Lingkungan — PT. Bevananda Mustika');

        // Lampirkan seluruh foto bukti langsung ke email
        foreach ($this->report->all_photo_paths as $idx => $path) {
            if (Storage::disk('public')->exists($path)) {
                $fullPath = Storage::disk('public')->path($path);
                $ext = pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'jpg';
                $mail->attach($fullPath, [
                    'as' => sprintf('foto-%d-%s.%s', $idx + 1, preg_replace('/[^A-Za-z0-9\-]/', '-', $this->report->report_number), $ext),
                ]);
            }
        }

        return $mail;
    }

    /**
     * Channel In-App (Database Notification) untuk lonceng navbar.
     */
    public function toDatabase(object $notifiable): array
    {
        $dept = $this->report->department;

        return [
            'accident_report_id' => $this->report->id,
            'report_number' => $this->report->report_number,
            'department_id' => $dept?->id,
            'department_code' => $dept?->code ?? '-',
            'department_name' => $dept?->name ?? '-',
            'record_date' => $this->report->incident_date->format('Y-m-d'),
            'record_date_formatted' => $this->report->incident_date->translatedFormat('d M Y'),
            'incident_time' => $this->report->formatted_incident_time,
            'location' => $this->report->area_location,
            'status' => 'k3_issue',
            'k3_category' => $this->report->accident_category,
            'k3_category_label' => $this->report->category_label,
            'status_label' => 'Laporan Kecelakaan Kerja',
            'priority' => 'critical',
            'notes' => "[{$this->report->report_number}] Korban: {$this->report->victim_name} ({$this->report->victim_position}) — {$this->report->chronology_and_root_cause}",
            'reporter_id' => $this->reporter->id,
            'reporter_name' => $this->report->reporter_name,
            'photo_url' => $this->report->photo_url,
            'url' => route('accident-reports.show', $this->report),
        ];
    }

    /**
     * Channel WhatsApp Gateway (pesan lengkap + seluruh lampiran foto).
     */
    public function toWhatsApp(object $notifiable): array
    {
        $dept = $this->report->department;
        $detailUrl = route('accident-reports.show', $this->report);
        $apdText = $this->report->using_ppe
            ? 'Ya'
            : 'Tidak'.($this->report->no_ppe_reason ? " ({$this->report->no_ppe_reason})" : '');

        $lines = [
            '🚨 *[LAPORAN KECELAKAAN KERJA]*',
            '📋 _Form Resmi BM-F-WM-12 R02_',
            '━━━━━━━━━━━━━━━━━━━━',
            "📄 *No. Laporan:* {$this->report->report_number}",
            "🏷️ *Klasifikasi:* {$this->report->classification_label}",
            "🔴 *Kategori / Keparahan:* *{$this->report->category_label}*",
            "👷 *Korban:* {$this->report->victim_name} ({$this->report->victim_position})",
            "🏢 *Departemen:* {$dept?->code} - {$dept?->name}",
            "📅 *Tanggal & Jam:* {$this->report->incident_date->translatedFormat('d F Y')} • {$this->report->formatted_incident_time} WIB".($this->report->shift ? " (Shift {$this->report->shift})" : ''),
            "📍 *Lokasi / Area:* {$this->report->area_location}",
            '🩹 *Bagian Cidera:* '.($this->report->injured_body_part ?: '-'),
            "🦺 *Memakai APD:* {$apdText}",
            "👤 *Pelapor:* {$this->report->reporter_name}",
            '',
            '📝 *Kronologi & Penyebab Utama:*',
            "_{$this->report->chronology_and_root_cause}_",
            '',
            '🔗 *Detail & Cetak PDF:*',
            $detailUrl,
            '━━━━━━━━━━━━━━━━━━━━',
            '_PT. Bevananda Mustika — Sistem Monitoring K3 & Lingkungan_',
        ];

        $allPaths = $this->report->all_photo_paths;
        $allUrls = $this->report->photo_urls;

        $firstPhotoUrl = $allUrls[0] ?? null;
        $firstPhotoPath = (! empty($allPaths[0]) && Storage::disk('public')->exists($allPaths[0]))
            ? Storage::disk('public')->path($allPaths[0])
            : null;

        $extraPhotos = [];
        for ($i = 1; $i < count($allPaths); $i++) {
            $path = $allPaths[$i];
            $fullPath = Storage::disk('public')->exists($path) ? Storage::disk('public')->path($path) : null;
            $extraPhotos[] = [
                'caption' => "Lampiran Foto #".($i + 1)." — {$this->report->report_number} ({$this->report->victim_name})",
                'image_url' => $allUrls[$i] ?? null,
                'photo_path' => $fullPath,
            ];
        }

        return [
            'message' => implode("\n", $lines),
            'image_url' => $firstPhotoUrl,
            'photo_path' => $firstPhotoPath,
            'extra_photos' => $extraPhotos,
        ];
    }
}
