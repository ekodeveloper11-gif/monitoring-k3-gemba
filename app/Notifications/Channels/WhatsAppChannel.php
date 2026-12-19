<?php

namespace App\Notifications\Channels;

use App\Services\WhatsAppNotificationService;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    public function __construct(
        protected WhatsAppNotificationService $whatsAppService
    ) {}

    /**
     * Kirim notifikasi melalui WhatsAppNotificationService.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $phone = method_exists($notifiable, 'routeNotificationForWhatsApp')
            ? $notifiable->routeNotificationForWhatsApp()
            : ($notifiable->phone ?? null);

        if (empty($phone)) {
            return;
        }

        $payload = $notification->toWhatsApp($notifiable);

        if (is_string($payload)) {
            $this->whatsAppService->send($phone, $payload);

            return;
        }

        if (is_array($payload) && ! empty($payload['message'])) {
            $primaryResult = $this->whatsAppService->send(
                $phone,
                (string) $payload['message'],
                $payload['image_url'] ?? null,
                $payload['photo_path'] ?? null
            );

            // Jika ada foto tambahan (#2, #3, dst.) dan pengiriman lampiran pertama berhasil tanpa fallback teks,
            // kirimkan foto tambahan tersebut agar seluruh bukti foto diterima di WhatsApp.
            if (
                ! empty($payload['extra_photos'])
                && is_array($payload['extra_photos'])
                && ($primaryResult['success'] ?? false)
                && ! ($primaryResult['used_fallback'] ?? false)
            ) {
                foreach ($payload['extra_photos'] as $extra) {
                    if (! empty($extra['image_url']) || ! empty($extra['photo_path'])) {
                        $this->whatsAppService->send(
                            $phone,
                            (string) ($extra['caption'] ?? 'Lampiran Foto Tambahan'),
                            $extra['image_url'] ?? null,
                            $extra['photo_path'] ?? null
                        );
                    }
                }
            }
        }
    }
}
