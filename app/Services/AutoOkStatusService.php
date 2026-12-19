<?php

namespace App\Services;

use App\Models\Department;
use App\Models\NotificationSetting;
use App\Models\SafetyRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AutoOkStatusService
{
    /**
     * Isi status OK (Hijau) otomatis untuk seluruh departemen aktif yang belum melapor pada tanggal target.
     * Tidak pernah menimpa departemen yang sudah memiliki catatan (OK, Oranye, atau Merah).
     *
     * @return array{ran: bool, reason: string|null, date: string, created: int, skipped: int, total_departments: int}
     */
    public function runForDate(?Carbon $targetDate = null, bool $force = false, ?int $actorId = null): array
    {
        $date = ($targetDate ?? Carbon::today())->copy()->startOfDay();
        $dateStr = $date->format('Y-m-d');
        $settings = NotificationSetting::current();

        if (! $force && ! $settings->auto_ok_enabled) {
            return [
                'ran' => false,
                'reason' => 'disabled',
                'date' => $dateStr,
                'created' => 0,
                'skipped' => 0,
                'total_departments' => 0,
            ];
        }

        if (! $force && ! $settings->auto_ok_include_weekends && $date->isWeekend()) {
            return [
                'ran' => false,
                'reason' => 'weekend',
                'date' => $dateStr,
                'created' => 0,
                'skipped' => 0,
                'total_departments' => 0,
            ];
        }

        $activeDeptQuery = Department::forCalendar();
        if (is_array($settings->auto_ok_department_ids)) {
            $assignedIds = array_values(array_filter(array_map('intval', $settings->auto_ok_department_ids)));
            if (empty($assignedIds)) {
                return [
                    'ran' => true,
                    'reason' => 'no_departments_assigned',
                    'date' => $dateStr,
                    'created' => 0,
                    'skipped' => 0,
                    'total_departments' => 0,
                ];
            }
            $activeDeptQuery->whereIn('id', $assignedIds);
        }

        $activeDeptIds = $activeDeptQuery->pluck('id');
        if ($activeDeptIds->isEmpty()) {
            return [
                'ran' => true,
                'reason' => null,
                'date' => $dateStr,
                'created' => 0,
                'skipped' => 0,
                'total_departments' => 0,
            ];
        }

        $existingDeptIds = SafetyRecord::query()
            ->whereDate('record_date', $dateStr)
            ->whereIn('department_id', $activeDeptIds)
            ->pluck('department_id')
            ->all();

        $missingDeptIds = $activeDeptIds->diff($existingDeptIds)->values();

        $resolvedActorId = $actorId
            ?? User::where('role', User::ROLE_ADMIN)->value('id')
            ?? User::value('id');

        $createdCount = 0;
        if ($missingDeptIds->isNotEmpty() && $resolvedActorId) {
            $nowTs = now();
            $rows = [];
            foreach ($missingDeptIds as $deptId) {
                $rows[] = [
                    'department_id' => $deptId,
                    'record_date' => $dateStr,
                    'overall_status' => SafetyRecord::STATUS_OK,
                    'incidents_count' => 0,
                    'notes' => 'Auto-update OK oleh sistem',
                    'created_by' => $resolvedActorId,
                    'updated_by' => $resolvedActorId,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];
            }

            DB::table('safety_records')->insertOrIgnore($rows);
            $createdCount = count($rows);
        }

        $settings->forceFill(['auto_ok_last_run_at' => now()])->saveQuietly();
        NotificationSetting::clearCache();

        return [
            'ran' => true,
            'reason' => null,
            'date' => $dateStr,
            'created' => $createdCount,
            'skipped' => count($existingDeptIds),
            'total_departments' => $activeDeptIds->count(),
        ];
    }

    /**
     * Pemicu otomatis ringan saat waktu saat ini sudah melewati auto_ok_time (cocok untuk Herd/lokal maupun scheduler).
     */
    public function runIfDueToday(): void
    {
        $settings = NotificationSetting::current();
        if (! $settings->auto_ok_enabled) {
            return;
        }

        $today = Carbon::today();
        if (! $settings->auto_ok_include_weekends && $today->isWeekend()) {
            return;
        }

        $scheduledTime = $settings->auto_ok_time ?: '17:00';
        if (now()->format('H:i') < $scheduledTime) {
            return;
        }

        $cacheKey = 'k3_auto_ok_ran_'.$today->format('Y-m-d').'_'.$scheduledTime;
        if (Cache::has($cacheKey)) {
            return;
        }

        $result = $this->runForDate($today, false);
        if ($result['ran']) {
            Cache::put($cacheKey, true, now()->endOfDay());
        }
    }
}
