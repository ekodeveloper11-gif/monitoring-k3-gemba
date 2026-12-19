<?php

namespace Tests\Feature;

use App\Services\WhatsAppNotificationService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppNotificationServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.whatsapp.driver' => 'fonnte',
            'services.whatsapp.api_url' => 'https://api.fonnte.com/send',
            'services.whatsapp.api_token' => 'test-token-123',
            'services.whatsapp.timeout' => 10,
        ]);
    }

    public function test_local_test_url_is_not_treated_as_public_url(): void
    {
        $service = new WhatsAppNotificationService;

        $this->assertFalse($service->isPublicUrl('http://monitoring-k3.test/storage/safety_photos/test.jpg'));
        $this->assertFalse($service->isPublicUrl('http://localhost:8000/storage/a.jpg'));
        $this->assertFalse($service->isPublicUrl('http://192.168.1.10/storage/a.jpg'));
        $this->assertTrue($service->isPublicUrl('https://k3.bevananda.co.id/storage/safety_photos/a.jpg'));
    }

    public function test_fonnte_falls_back_to_text_only_when_attachment_rejected_with_http_200_status_false(): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'k3_wa_').'.jpg';
        file_put_contents($tmpFile, 'fake-image-bytes');

        try {
            Http::fake([
                'https://api.fonnte.com/send' => Http::sequence()
                    // Percobaan 1 (multipart file): Fonnte balas HTTP 200 tapi status: false
                    ->push(['status' => false, 'reason' => 'your package does not support file attachment'], 200)
                    // Percobaan 2 (fallback teks saja): sukses
                    ->push(['status' => true, 'detail' => 'success! message in queue'], 200),
            ]);

            $service = new WhatsAppNotificationService;
            $result = $service->send(
                '085892191503',
                '[ALERT K3] Kejadian di Produksi',
                'http://monitoring-k3.test/storage/safety_photos/sample.jpg',
                $tmpFile
            );

            $this->assertTrue($result['success']);

            $recorded = Http::recorded();
            $this->assertCount(2, $recorded);

            /** @var Request $firstReq */
            $firstReq = $recorded[0][0];
            $this->assertTrue($firstReq->isMultipart());

            /** @var Request $secondReq */
            $secondReq = $recorded[1][0];
            $this->assertFalse($secondReq->isMultipart());
            $this->assertSame('6285892191503', $secondReq['target']);
            $this->assertArrayNotHasKey('url', $secondReq->data());
        } finally {
            @unlink($tmpFile);
        }
    }
}
