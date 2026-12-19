<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppNotificationService
{
    protected string $driver;

    protected string $apiUrl;

    protected string $apiToken;

    protected int $timeout;

    public function __construct()
    {
        $this->driver = strtolower((string) config('services.whatsapp.driver', 'fonnte'));
        $this->apiUrl = (string) config('services.whatsapp.api_url', '');
        $this->apiToken = (string) config('services.whatsapp.api_token', '');
        $this->timeout = (int) config('services.whatsapp.timeout', 15);
    }

    /**
     * Kirim pesan WhatsApp melalui gateway yang dikonfigurasi di .env (WA_API_URL & WA_API_TOKEN).
     * Mendukung Fonnte (termasuk upload file lokal & fallback teks otomatis), Wablas, dan Generic HTTP POST.
     *
     * @return array{success: bool, status: int|null, message: string, response?: mixed}
     */
    public function send(string $phone, string $message, ?string $imageUrl = null, ?string $localPhotoPath = null): array
    {
        $normalizedPhone = $this->normalizePhone($phone);

        if (empty($normalizedPhone)) {
            return [
                'success' => false,
                'status' => null,
                'message' => 'Nomor WhatsApp penerima kosong atau tidak valid.',
            ];
        }

        if (empty($this->apiUrl) || empty($this->apiToken)) {
            Log::warning('WhatsAppNotificationService: WA_API_URL atau WA_API_TOKEN belum dikonfigurasi.', [
                'phone' => $normalizedPhone,
            ]);

            return [
                'success' => false,
                'status' => null,
                'message' => 'Konfigurasi WA_API_URL atau WA_API_TOKEN belum diisi di .env.',
            ];
        }

        $hasAttachment = ! empty($imageUrl) || (! empty($localPhotoPath) && is_file($localPhotoPath));

        try {
            $response = $this->dispatchByDriver($normalizedPhone, $message, $imageUrl, $localPhotoPath);
            $evaluated = $this->evaluateResponse($response);

            if ($evaluated['success']) {
                Log::info('WhatsAppNotificationService: Pesan berhasil dikirim.', [
                    'driver' => $this->driver,
                    'phone' => $normalizedPhone,
                    'status' => $response->status(),
                    'response' => $evaluated['body'],
                ]);

                return [
                    'success' => true,
                    'status' => $response->status(),
                    'message' => 'Pesan WhatsApp berhasil dikirim.',
                    'used_fallback' => false,
                    'response' => $evaluated['body'],
                ];
            }

            // Fallback otomatis ke teks saja jika pengiriman dengan lampiran foto ditolak gateway
            // (misal: paket Fonnte tidak mendukung attachment atau URL lokal tidak dapat diakses server gateway)
            if ($hasAttachment) {
                Log::warning('WhatsAppNotificationService: Pengiriman dengan lampiran foto ditolak gateway, mencoba ulang kirim teks saja.', [
                    'driver' => $this->driver,
                    'phone' => $normalizedPhone,
                    'status' => $response->status(),
                    'reason' => $evaluated['message'],
                    'response' => $evaluated['body'],
                ]);

                $fallbackResponse = $this->dispatchByDriver($normalizedPhone, $message, null, null);
                $fallbackEvaluated = $this->evaluateResponse($fallbackResponse);

                if ($fallbackEvaluated['success']) {
                    Log::info('WhatsAppNotificationService: Pesan berhasil dikirim (fallback teks tanpa lampiran).', [
                        'driver' => $this->driver,
                        'phone' => $normalizedPhone,
                        'status' => $fallbackResponse->status(),
                        'response' => $fallbackEvaluated['body'],
                    ]);

                    return [
                        'success' => true,
                        'status' => $fallbackResponse->status(),
                        'message' => 'Pesan WhatsApp berhasil dikirim (tanpa lampiran foto).',
                        'used_fallback' => true,
                        'response' => $fallbackEvaluated['body'],
                    ];
                }

                $response = $fallbackResponse;
                $evaluated = $fallbackEvaluated;
            }

            Log::error('WhatsAppNotificationService: Gagal mengirim pesan WhatsApp.', [
                'driver' => $this->driver,
                'phone' => $normalizedPhone,
                'status' => $response->status(),
                'reason' => $evaluated['message'],
                'body' => $evaluated['body'],
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => $evaluated['message'],
                'response' => $evaluated['body'],
            ];
        } catch (Throwable $e) {
            Log::error('WhatsAppNotificationService: Exception saat mengirim WhatsApp.', [
                'driver' => $this->driver,
                'phone' => $normalizedPhone,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status' => null,
                'message' => 'Terjadi kesalahan koneksi gateway WA: '.$e->getMessage(),
            ];
        }
    }

    protected function dispatchByDriver(string $phone, string $message, ?string $imageUrl, ?string $localPhotoPath): Response
    {
        return match ($this->driver) {
            'wablas' => $this->sendViaWablas($phone, $message, $imageUrl),
            'generic' => $this->sendViaGeneric($phone, $message, $imageUrl),
            default => $this->sendViaFonnte($phone, $message, $imageUrl, $localPhotoPath),
        };
    }

    /**
     * Evaluasi respons HTTP + body JSON gateway (Fonnte/Wablas sering mengembalikan HTTP 200 dengan {"status": false}).
     *
     * @return array{success: bool, message: string, body: mixed}
     */
    protected function evaluateResponse(Response $response): array
    {
        $json = $response->json();
        $body = is_array($json) ? $json : $response->body();

        if (! $response->successful()) {
            $reason = is_array($json) ? ($json['reason'] ?? $json['message'] ?? null) : null;

            return [
                'success' => false,
                'message' => $reason
                    ? 'Gateway menolak permintaan: '.$reason
                    : 'Gateway mengembalikan status HTTP '.$response->status(),
                'body' => $body,
            ];
        }

        if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
            $reason = $json['reason'] ?? $json['message'] ?? 'Ditolak oleh gateway WhatsApp.';

            return [
                'success' => false,
                'message' => (string) $reason,
                'body' => $body,
            ];
        }

        return [
            'success' => true,
            'message' => 'OK',
            'body' => $body,
        ];
    }

    /**
     * Driver Fonnte (https://api.fonnte.com/send)
     * - Jika URL publik -> kirim via parameter `url`
     * - Jika URL lokal (mis. .test / localhost) dan file fisik tersedia -> kirim via multipart `file`
     */
    protected function sendViaFonnte(string $phone, string $message, ?string $imageUrl = null, ?string $localPhotoPath = null): Response
    {
        $payload = [
            'target' => $phone,
            'message' => $message,
            'countryCode' => '62',
        ];

        $http = Http::timeout($this->timeout)
            ->withHeaders([
                'Authorization' => $this->apiToken,
            ]);

        if (! empty($imageUrl) && $this->isPublicUrl($imageUrl)) {
            $payload['url'] = $imageUrl;

            return $http->asForm()->post($this->apiUrl, $payload);
        }

        if (! empty($localPhotoPath) && is_file($localPhotoPath) && is_readable($localPhotoPath)) {
            return $http
                ->attach('file', file_get_contents($localPhotoPath), basename($localPhotoPath))
                ->post($this->apiUrl, $payload);
        }

        return $http->asForm()->post($this->apiUrl, $payload);
    }

    /**
     * Driver Wablas (https://*.wablas.com/api/send-message)
     */
    protected function sendViaWablas(string $phone, string $message, ?string $imageUrl = null): Response
    {
        $payload = [
            'phone' => $phone,
            'message' => $message,
        ];

        if (! empty($imageUrl) && $this->isPublicUrl($imageUrl)) {
            $payload['image'] = $imageUrl;
        }

        return Http::timeout($this->timeout)
            ->withHeaders([
                'Authorization' => $this->apiToken,
            ])
            ->post($this->apiUrl, $payload);
    }

    /**
     * Driver Generic JSON HTTP POST (Bearer Token)
     */
    protected function sendViaGeneric(string $phone, string $message, ?string $imageUrl = null): Response
    {
        $payload = [
            'phone' => $phone,
            'target' => $phone,
            'message' => $message,
            'image_url' => (! empty($imageUrl) && $this->isPublicUrl($imageUrl)) ? $imageUrl : null,
        ];

        return Http::timeout($this->timeout)
            ->withToken($this->apiToken)
            ->acceptJson()
            ->post($this->apiUrl, $payload);
    }

    /**
     * Cek apakah URL dapat diakses dari internet publik (bukan localhost, *.test, *.local, atau IP privat).
     */
    public function isPublicUrl(?string $url): bool
    {
        if (empty($url)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (empty($host)) {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return false;
        }

        foreach (['.test', '.local', '.localhost', '.internal', '.lan'] as $localTld) {
            if (str_ends_with($host, $localTld)) {
                return false;
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        return true;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->apiUrl) && ! empty($this->apiToken);
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits ?? '';
    }
}
