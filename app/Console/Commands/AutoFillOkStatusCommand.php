<?php

namespace App\Console\Commands;

use App\Models\NotificationSetting;
use App\Services\AutoOkStatusService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoFillOkStatusCommand extends Command
{
    protected $signature = 'k3:auto-fill-ok
                            {--date= : Tanggal target (YYYY-MM-DD), default hari ini}
                            {--force : Paksa jalankan meskipun fitur nonaktif / weekend / belum jamnya}';

    protected $description = 'Isi otomatis status OK (Hijau) untuk semua departemen aktif yang tidak memiliki kejadian kecelakaan.';

    public function handle(AutoOkStatusService $service): int
    {
        $force = (bool) $this->option('force');
        $dateOption = $this->option('date');
        $targetDate = $dateOption ? Carbon::parse($dateOption) : Carbon::today();

        if (! $force && ! $dateOption) {
            $settings = NotificationSetting::current();
            $scheduledTime = $settings->auto_ok_time ?: '17:00';
            if (now()->format('H:i') < $scheduledTime) {
                $this->info("Belum mencapai jam jadwal auto-update ({$scheduledTime} WIB).");

                return self::SUCCESS;
            }
        }

        $result = $service->runForDate($targetDate, $force);

        if (! $result['ran']) {
            $this->info("Auto-update dilewati (alasan: {$result['reason']}).");

            return self::SUCCESS;
        }

        $this->info("Auto-update OK ({$result['date']}) selesai: {$result['created']} departemen diisi OK, {$result['skipped']} sudah memiliki data.");

        return self::SUCCESS;
    }
}
