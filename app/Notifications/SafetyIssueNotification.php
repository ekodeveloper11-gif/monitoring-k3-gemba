<?php

namespace App\Notifications;

use App\Models\NotificationSetting;
use App\Models\SafetyIncident;
use App\Models\User;
use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Storage;

class SafetyIssueNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(
        public SafetyIncident $incident,
        public User $reporter
    ) {
        $this->incident->loadMissing('safetyRecord.department');
    }

    /**
     * Tentukan channel aktif berdasarkan Pengaturan Notifikasi di database.
     */
    public function via(object $notifiable): array
    {
        $settings = NotificationSetting::current();
        $channels = [];

        if ($this->incident->isEnvIssue() && ! $settings->notify_on_env_issue) {
            return [];
        }

        if ($this->incident->isK3Issue() && ! $settings->notify_on_k3_issue) {
            return [];
        }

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
     * Channel Email (MailMessage) dengan detail lengkap kejadian & lampiran foto bukti.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $record = $this->incident->safetyRecord;
        $department = $record->department;
        $statusLabel = $this->incident->category_alert_label;
        $formattedDate = $record->record_date->translatedFormat('l, d F Y');
        $detailUrl = $this->detailUrl();
        $isHighPriority = $this->incident->isK3Issue();

        $k3CategoryLabel = $this->incident->k3_category_label;
        $subjectPrefix = $isHighPriority
            ? ($k3CategoryLabel ? "[PRIORITAS TINGGI - ALERT K3 | {$k3CategoryLabel}]" : '[PRIORITAS TINGGI - ALERT K3]')
            : '[ALERT LINGKUNGAN]';

        $timeText = $this->incident->formatted_time ? $this->incident->formatted_time.' WIB' : '-';
        $locationText = $this->incident->location ?: '-';

        $mail = (new MailMessage)
            ->subject("{$subjectPrefix} {$department->code} - {$department->name} ({$record->record_date->format('d/m/Y')})")
            ->greeting("Halo {$notifiable->name},")
            ->line('Terdapat laporan kejadian baru pada sistem Safety & Environmental Cross Calendar PT. Bevananda Mustika:')
            ->line("**Kategori:** {$statusLabel}");

        if ($isHighPriority && $k3CategoryLabel) {
            $mail->line("**Tingkat Keparahan K3:** {$k3CategoryLabel}");
        }

        $mail->line("**Departemen:** {$department->code} - {$department->name}")
            ->line("**Tanggal Kejadian:** {$formattedDate}")
            ->line("**Jam Kejadian:** {$timeText}")
            ->line("**Lokasi / Area:** {$locationText}")
            ->line("**Pelapor:** {$this->reporter->name}")
            ->line('**Catatan Kejadian:** '.($this->incident->notes ?: '-'));

        if ($this->incident->photo_url) {
            $mail->line("**Pratinjau Foto Bukti:** {$this->incident->photo_url}");
        }

        $mail->action('Lihat Foto & Detail di Kalender K3', $detailUrl)
            ->line('Mohon segera dilakukan tindak lanjut sesuai prosedur K3 & Lingkungan PT. Bevananda Mustika.')
            ->salutation('Hormat kami, Sistem Monitoring K3 & Lingkungan — PT. Bevananda Mustika');

        if ($isHighPriority) {
            $mail->priority(1);
        }

        if (! empty($this->incident->photo_path) && Storage::disk('public')->exists($this->incident->photo_path)) {
            $fullPath = Storage::disk('public')->path($this->incident->photo_path);
            $mail->attach($fullPath, [
                'as' => 'bukti-'.$department->code.'-'.$record->record_date->format('Ymd').'-inc'.$this->incident->id.'.'.pathinfo($fullPath, PATHINFO_EXTENSION),
            ]);
        }

        return $mail;
    }

    /**
     * Channel In-App (Database Notification) untuk lonceng navbar.
     */
    public function toDatabase(object $notifiable): array
    {
        $record = $this->incident->safetyRecord;
        $department = $record->department;

        return [
            'safety_incident_id' => $this->incident->id,
            'safety_record_id' => $record->id,
            'department_id' => $department->id,
            'department_code' => $department->code,
            'department_name' => $department->name,
            'record_date' => $record->record_date->format('Y-m-d'),
            'record_date_formatted' => $record->record_date->translatedFormat('d M Y'),
            'incident_time' => $this->incident->formatted_time,
            'location' => $this->incident->location,
            'status' => $this->incident->category,
            'k3_category' => $this->incident->k3_category,
            'k3_category_label' => $this->incident->k3_category_label,
            'status_label' => $this->incident->category_alert_label,
            'priority' => $this->incident->isK3Issue() ? 'critical' : 'high',
            'notes' => $this->incident->notes ?: '-',
            'reporter_id' => $this->reporter->id,
            'reporter_name' => $this->reporter->name,
            'photo_url' => $this->incident->photo_url,
            'url' => $this->detailUrl(),
        ];
    }

    /**
     * Channel WhatsApp Gateway dengan format pesan resmi PT. Bevananda Mustika.
     */
    public function toWhatsApp(object $notifiable): array
    {
        $record = $this->incident->safetyRecord;
        $department = $record->department;
        $statusLabel = $this->incident->category_alert_label;
        $formattedDate = $record->record_date->translatedFormat('d F Y');
        $timeText = $this->incident->formatted_time ? $this->incident->formatted_time.' WIB' : '-';
        $locationText = $this->incident->location ?: '-';
        $notes = $this->incident->notes ?: '-';
        $detailUrl = $this->detailUrl();

        $isK3 = $this->incident->isK3Issue();
        $header = $isK3
            ? '🚨 *[ALERT K3 — PRIORITAS TINGGI]*'
            : '⚠️ *[ALERT LINGKUNGAN]*';
        $categoryIcon = $isK3 ? '🔴' : '🟠';

        $lines = [
            $header,
            '━━━━━━━━━━━━━━━━━━━━',
            "{$categoryIcon} *Kategori:* {$statusLabel}",
        ];

        if ($isK3 && $this->incident->k3_category_label) {
            $lines[] = "⚠️ *Tingkat Keparahan:* *{$this->incident->k3_category_label}*";
        }

        $lines = array_merge($lines, [
            "🏢 *Departemen:* {$department->code} - {$department->name}",
            "📅 *Tanggal:* {$formattedDate}",
            "⏰ *Jam:* {$timeText}",
            "📍 *Lokasi:* {$locationText}",
            "👤 *Pelapor:* {$this->reporter->name}",
            '',
            '📝 *Catatan Kejadian:*',
            "_{$notes}_",
            '',
            '🔗 *Lihat Foto & Detail:*',
            $detailUrl,
            '━━━━━━━━━━━━━━━━━━━━',
            '_PT. Bevananda Mustika — Sistem Monitoring K3 & Lingkungan_',
        ]);

        $message = implode("\n", $lines);

        $photoFullPath = null;
        if (! empty($this->incident->photo_path) && Storage::disk('public')->exists($this->incident->photo_path)) {
            $photoFullPath = Storage::disk('public')->path($this->incident->photo_path);
        }

        return [
            'message' => $message,
            'image_url' => $this->incident->photo_url,
            'photo_path' => $photoFullPath,
        ];
    }

    protected function detailUrl(): string
    {
        $record = $this->incident->safetyRecord;

        return route('calendar.index', [
            'department_id' => $record->department_id,
            'month' => $record->record_date->month,
            'year' => $record->record_date->year,
            'highlight_date' => $record->record_date->format('Y-m-d'),
        ]);
    }
}
