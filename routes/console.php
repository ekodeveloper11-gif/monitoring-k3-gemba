<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal Auto-Update OK (Hijau) harian sesuai pengaturan Admin (auto_ok_enabled & auto_ok_time)
Schedule::command('k3:auto-fill-ok')->everyFiveMinutes()->withoutOverlapping();
