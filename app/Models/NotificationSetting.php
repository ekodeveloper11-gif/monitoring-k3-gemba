<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class NotificationSetting extends Model
{
    public const CACHE_KEY = 'k3_notification_settings';

    protected $fillable = [
        'in_app_enabled',
        'email_enabled',
        'whatsapp_enabled',
        'notify_on_env_issue',
        'notify_on_k3_issue',
        'lti_baseline_date',
        'auto_ok_enabled',
        'auto_ok_time',
        'auto_ok_include_weekends',
        'auto_ok_department_ids',
        'auto_ok_last_run_at',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'in_app_enabled' => 'boolean',
            'email_enabled' => 'boolean',
            'whatsapp_enabled' => 'boolean',
            'notify_on_env_issue' => 'boolean',
            'notify_on_k3_issue' => 'boolean',
            'lti_baseline_date' => 'date',
            'auto_ok_enabled' => 'boolean',
            'auto_ok_include_weekends' => 'boolean',
            'auto_ok_department_ids' => 'array',
            'auto_ok_last_run_at' => 'datetime',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ambil pengaturan notifikasi aktif (di-cache agar ringan di queue & request).
     */
    public static function current(): self
    {
        return Cache::remember(self::CACHE_KEY, 300, function () {
            return self::query()->first() ?? self::create([
                'in_app_enabled' => true,
                'email_enabled' => true,
                'whatsapp_enabled' => false,
                'notify_on_env_issue' => true,
                'notify_on_k3_issue' => true,
            ]);
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
