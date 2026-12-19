<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\NotificationSetting;
use App\Models\SafetyRecord;
use App\Models\User;
use App\Services\AutoOkStatusService;
use Carbon\Carbon;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoOkSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            DepartmentSeeder::class,
            SafetyStatusSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_only_admin_can_update_and_trigger_auto_ok(): void
    {
        $pic = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();

        $this->actingAs($pic)->post(route('settings.auto-ok.run'))->assertForbidden();
        $this->actingAs($viewer)->post(route('settings.auto-ok.run'))->assertForbidden();
    }

    public function test_admin_can_configure_auto_ok_and_fills_only_empty_active_departments(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $deptFa = Department::where('code', 'FA')->firstOrFail();

        // Nonaktifkan FA agar dipastikan tidak ikut di-auto-OK
        $deptFa->update(['is_active' => false]);

        $targetDate = Carbon::parse('2026-12-16'); // Rabu (hari kerja)

        // PD sudah memiliki temuan Merah (k3_issue) pada tanggal target -> TIDAK boleh tertimpa!
        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => $targetDate->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_K3_ISSUE,
            'incidents_count' => 1,
            'created_by' => $admin->id,
        ]);

        // Saat auto_ok_enabled = false, service tanpa force tidak berjalan
        $service = app(AutoOkStatusService::class);
        $skippedResult = $service->runForDate($targetDate, false);
        $this->assertFalse($skippedResult['ran']);
        $this->assertSame('disabled', $skippedResult['reason']);

        // Admin mengaktifkan Auto-Update OK jam 17:00
        $this->actingAs($admin)
            ->put(route('settings.notifications.update'), [
                'in_app_enabled' => '1',
                'email_enabled' => '1',
                'notify_on_env_issue' => '1',
                'notify_on_k3_issue' => '1',
                'auto_ok_enabled' => '1',
                'auto_ok_time' => '17:00',
                'auto_ok_include_weekends' => '0',
            ])
            ->assertRedirect();

        NotificationSetting::clearCache();
        $settings = NotificationSetting::current();
        $this->assertTrue($settings->auto_ok_enabled);
        $this->assertSame('17:00', $settings->auto_ok_time);
        $this->assertFalse($settings->auto_ok_include_weekends);

        // Admin memicu manual untuk tanggal target
        $this->actingAs($admin)
            ->post(route('settings.auto-ok.run'), [
                'target_date' => $targetDate->format('Y-m-d'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // PD tetap Merah (k3_issue), tidak tertimpa!
        $this->assertDatabaseHas('safety_records', [
            'department_id' => $deptPd->id,
            'record_date' => $targetDate->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_K3_ISSUE,
        ]);

        // FA (nonaktif) tidak diisi
        $this->assertDatabaseMissing('safety_records', [
            'department_id' => $deptFa->id,
            'record_date' => $targetDate->format('Y-m-d'),
        ]);

        // Seluruh departemen aktif lainnya (12 - 1 = 11) otomatis terisi OK (Hijau)
        $activeCount = Department::active()->count();
        $okCount = SafetyRecord::whereDate('record_date', $targetDate->format('Y-m-d'))
            ->where('overall_status', SafetyRecord::STATUS_OK)
            ->count();

        $this->assertSame($activeCount - 1, $okCount);
        $this->assertNotNull(NotificationSetting::current()->auto_ok_last_run_at);

        // Uji assignment departemen spesifik: hanya assign QC & TK untuk tanggal baru
        $deptQc = Department::where('code', 'QC')->firstOrFail();
        $deptTk = Department::where('code', 'TK')->firstOrFail();
        $deptGd = Department::where('code', 'GD')->firstOrFail();
        $targetDate2 = Carbon::parse('2026-12-17');

        $this->actingAs($admin)
            ->put(route('settings.notifications.update'), [
                'in_app_enabled' => '1',
                'email_enabled' => '1',
                'notify_on_env_issue' => '1',
                'notify_on_k3_issue' => '1',
                'auto_ok_enabled' => '1',
                'auto_ok_time' => '17:00',
                'auto_ok_departments_submitted' => '1',
                'auto_ok_department_ids' => [$deptQc->id, $deptTk->id],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('settings.auto-ok.run'), [
                'target_date' => $targetDate2->format('Y-m-d'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('safety_records', [
            'department_id' => $deptQc->id,
            'record_date' => $targetDate2->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_OK,
        ]);
        $this->assertDatabaseHas('safety_records', [
            'department_id' => $deptTk->id,
            'record_date' => $targetDate2->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_OK,
        ]);
        // GD tidak dicentang -> TIDAK boleh terisi otomatis
        $this->assertDatabaseMissing('safety_records', [
            'department_id' => $deptGd->id,
            'record_date' => $targetDate2->format('Y-m-d'),
        ]);
    }
}
