<?php

namespace Tests\Feature;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\MonthlyManHour;
use App\Models\User;
use App\Services\SafetyMetricsService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SafetyMetricsTest extends TestCase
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

    public function test_man_hours_crud_rbac_allows_admin_and_hr_only(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $picPd = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();
        $deptHr = Department::where('code', 'HR')->firstOrFail();

        $hrUser = User::create([
            'name' => 'Staff HRD',
            'email' => 'hr@bevananda.co.id',
            'password' => Hash::make('password123'),
            'department_id' => $deptHr->id,
            'role' => User::ROLE_PIC,
            'is_active' => true,
        ]);

        // PIC Produksi & Viewer ditolak 403
        $this->actingAs($picPd)->get(route('man-hours.index'))->assertForbidden();
        $this->actingAs($viewer)->get(route('man-hours.index'))->assertForbidden();

        // Admin & HR boleh akses & simpan
        $this->actingAs($admin)->get(route('man-hours.index'))->assertOk();
        $this->actingAs($hrUser)->get(route('man-hours.index'))->assertOk();

        $this->actingAs($hrUser)->post(route('man-hours.store'), [
            'year' => 2026,
            'month' => 1,
            'department_id' => '',
            'total_employees' => 200,
            'total_man_hours' => 50000,
            'notes' => 'Total perusahaan Jan 2026',
        ])->assertRedirect(route('man-hours.index', ['year' => 2026]));

        $this->assertDatabaseHas('monthly_man_hours', [
            'year' => 2026,
            'month' => 1,
            'department_id' => null,
            'total_employees' => 200,
        ]);

        // Duplikat total perusahaan bulan yang sama ditolak
        $this->actingAs($admin)->post(route('man-hours.store'), [
            'year' => 2026,
            'month' => 1,
            'department_id' => '',
            'total_employees' => 210,
            'total_man_hours' => 51000,
        ])->assertSessionHasErrors(['month']);
    }

    public function test_safety_metrics_service_calculates_all_indicators_accurately_and_handles_zero_hours(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $service = app(SafetyMetricsService::class);

        // 1. Saat total_man_hours == 0: tidak division by zero, kembalikan null / '-'
        $empty = $service->calculate(2026);
        $this->assertFalse($empty['has_man_hours']);
        $this->assertNull($empty['ltifr']);
        $this->assertSame('-', $empty['ltifr_display']);
        $this->assertSame('-', $empty['sr_display']);
        $this->assertSame('-', $empty['trifr_display']);
        $this->assertSame('-', $empty['ir_display']);

        // 2. Masukkan Man-Hours Jan & Feb 2026 (total = 100.000 jam, rata-rata 250 karyawan)
        MonthlyManHour::create([
            'year' => 2026,
            'month' => 1,
            'department_id' => null,
            'total_employees' => 250,
            'total_man_hours' => 50000,
            'created_by' => $admin->id,
        ]);
        MonthlyManHour::create([
            'year' => 2026,
            'month' => 2,
            'department_id' => null,
            'total_employees' => 250,
            'total_man_hours' => 50000,
            'created_by' => $admin->id,
        ]);

        // 3. Masukkan Laporan Kecelakaan Kerja:
        // - 1 LTI pada 2026-01-31 (hilang 5 hari) -> sisa hari di Jan = 0, jadi Safe Man-Hours = 50.000 (Feb penuh!)
        // - 1 MTC pada 2026-02-10
        // - 1 FAC pada 2026-02-12
        // - 6 Nearmiss pada Feb 2026
        $base = [
            'accident_classification' => 'workplace_incident',
            'victim_name' => 'Karyawan Uji',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'area_location' => 'Line 1',
            'incident_time' => '09:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Kronologi uji',
            'report_city' => 'Cikarang',
            'report_date' => '2026-02-15',
            'reporter_name' => 'Admin MR',
            'created_by' => $admin->id,
        ];

        AccidentReport::create(array_merge($base, [
            'report_number' => 'LKK/BM/2026/01/001',
            'accident_category' => 'lti',
            'incident_date' => '2026-01-31',
            'lost_time_value' => 5,
            'lost_time_unit' => 'hari',
        ]));

        AccidentReport::create(array_merge($base, [
            'report_number' => 'LKK/BM/2026/02/001',
            'accident_category' => 'mtc',
            'incident_date' => '2026-02-10',
        ]));

        AccidentReport::create(array_merge($base, [
            'report_number' => 'LKK/BM/2026/02/002',
            'accident_category' => 'fac',
            'incident_date' => '2026-02-12',
        ]));

        for ($i = 1; $i <= 6; $i++) {
            AccidentReport::create(array_merge($base, [
                'report_number' => sprintf('LKK/BM/2026/02/10%d', $i),
                'accident_category' => 'nearmiss',
                'incident_date' => '2026-02-14',
            ]));
        }

        $res = $service->calculate(2026);

        // LTIFR = (1 * 1.000.000) / 100.000 = 10.0
        $this->assertSame(10.0, $res['ltifr']);
        // SR = (5 * 1.000.000) / 100.000 = 50.0
        $this->assertSame(50.0, $res['sr']);
        // TRIFR = ((0 + 1 + 1) * 1.000.000) / 100.000 = 20.0
        $this->assertSame(20.0, $res['trifr']);
        // IR (%) = ((1 + 1) / 250) * 100 = 0.8%
        $this->assertSame(0.8, $res['ir']);
        // Safe Man-Hours sejak 31 Jan 2026 = 50.000 jam (Feb)
        $this->assertSame(50000.0, $res['safe_man_hours']);
        // Nearmiss Ratio = 6 / (1 + 1 + 1) = 2.0
        $this->assertSame(2.0, $res['nearmiss_ratio']);

        // Cek endpoint /analytics/data menyertakan k3_metrics + trend 12 bulan
        $json = $this->actingAs($admin)
            ->getJson(route('analytics.data', ['year' => 2026]))
            ->assertOk()
            ->json();

        $this->assertSame(10, $json['k3_metrics']['ltifr']);
        $this->assertSame(20, $json['k3_metrics']['trifr']);
        $this->assertCount(12, $json['k3_metrics']['trend']['ltifr']);
        $this->assertSame(20, $json['k3_metrics']['trend']['ltifr'][0]); // Jan: 1 / 50.000 * 1jt = 20
        $this->assertSame(0, $json['k3_metrics']['trend']['ltifr'][1]);  // Feb: 0 LTI
        $this->assertSame(20, $json['k3_metrics']['trend']['trifr'][1]); // Feb: 1 MTC / 50.000 * 1jt = 20
    }
}
