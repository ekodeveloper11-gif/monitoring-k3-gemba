<?php

namespace App\Services;

use App\Models\AccidentReport;
use App\Models\NotificationSetting;
use App\Models\SafetyIncident;
use App\Models\User;
use App\Notifications\AccidentReportNotification;
use App\Notifications\SafetyIssueNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class SafetyNotificationDispatcher
{
    /**
     * Kirim notifikasi temuan K3/Lingkungan setiap kali satu SafetyIncident baru ditambahkan.
     * Penerima: seluruh user aktif dengan receive_notifications = true serta PIC departemen terkait.
     */
    public function dispatchForIncident(SafetyIncident $incident, User $reporter): int
    {
        $incident->loadMissing('safetyRecord.department');

        if (! $incident->safetyRecord) {
            return 0;
        }

        $settings = NotificationSetting::current();

        if (! $settings->in_app_enabled && ! $settings->email_enabled && ! $settings->whatsapp_enabled) {
            return 0;
        }

        if ($incident->isEnvIssue() && ! $settings->notify_on_env_issue) {
            return 0;
        }

        if ($incident->isK3Issue() && ! $settings->notify_on_k3_issue) {
            return 0;
        }

        $recipients = $this->resolveRecipients($incident->safetyRecord->department_id);

        if ($recipients->isEmpty()) {
            return 0;
        }

        Notification::send($recipients, new SafetyIssueNotification($incident, $reporter));

        return $recipients->count();
    }

    /**
     * Kirim notifikasi Laporan Kecelakaan Kerja (BM-F-WM-12 R02) ke seluruh penerima global
     * (receive_notifications = true) serta PIC departemen terkait (In-App, Email, WhatsApp).
     */
    public function dispatchForAccidentReport(AccidentReport $report, User $reporter): int
    {
        $report->loadMissing('department');
        $settings = NotificationSetting::current();

        if (! $settings->in_app_enabled && ! $settings->email_enabled && ! $settings->whatsapp_enabled) {
            return 0;
        }

        $recipients = $this->resolveRecipients((int) $report->department_id);

        if ($recipients->isEmpty()) {
            return 0;
        }

        Notification::send($recipients, new AccidentReportNotification($report, $reporter));

        return $recipients->count();
    }

    /**
     * Kumpulkan penerima unik:
     * 1. Seluruh user aktif dengan receive_notifications = true (Admin/MR, Tim K3, dll)
     * 2. Seluruh PIC aktif pada departemen kejadian
     */
    public function resolveRecipients(int $departmentId): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->where(function ($query) use ($departmentId) {
                $query->where('receive_notifications', true)
                    ->orWhere(function ($q) use ($departmentId) {
                        $q->where('role', User::ROLE_PIC)
                            ->where('department_id', $departmentId);
                    });
            })
            ->get()
            ->unique('id')
            ->values();
    }
}
