<?php

namespace Database\Seeders;

use App\Models\NotificationSetting;
use Illuminate\Database\Seeder;

class NotificationSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (! NotificationSetting::query()->exists()) {
            NotificationSetting::create([
                'in_app_enabled' => true,
                'email_enabled' => true,
                'whatsapp_enabled' => false,
                'notify_on_env_issue' => true,
                'notify_on_k3_issue' => true,
            ]);
        }
    }
}
