<?php

namespace Database\Seeders;

use App\Models\SafetyStatus;
use Illuminate\Database\Seeder;

class SafetyStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            [
                'code' => 'ok',
                'name' => 'OK / Aman',
                'color_hex' => '#16a34a',
                'description' => 'Kondisi kerja aman, nihil insiden K3 maupun temuan lingkungan. Foto bersifat opsional.',
                'requires_photo' => false,
                'triggers_notification' => false,
                'priority' => 'normal',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'code' => 'env_issue',
                'name' => 'Isu Lingkungan',
                'color_hex' => '#f97316',
                'description' => 'Temuan atau penyimpangan aspek lingkungan (tumpahan B3, limbah, emisi, kebisingan, dll). Foto bukti wajib & memicu notifikasi.',
                'requires_photo' => true,
                'triggers_notification' => true,
                'priority' => 'high',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'code' => 'k3_issue',
                'name' => 'Isu K3',
                'color_hex' => '#dc2626',
                'description' => 'Temuan bahaya, near-miss, unsafe action/condition, atau kecelakaan kerja. Foto bukti wajib & memicu notifikasi prioritas tinggi.',
                'requires_photo' => true,
                'triggers_notification' => true,
                'priority' => 'critical',
                'sort_order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($statuses as $status) {
            SafetyStatus::updateOrCreate(
                ['code' => $status['code']],
                $status
            );
        }
    }
}
