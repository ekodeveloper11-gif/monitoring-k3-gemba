<?php

namespace Tests\Feature;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsDashboardTest extends TestCase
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

    public function test_guest_cannot_access_analytics_pages(): void
    {
        $this->get(route('analytics.index'))->assertRedirect(route('login'));
        $this->get(route('analytics.data'))->assertRedirect(route('login'));
    }

    public function test_admin_and_viewer_can_view_analytics_dashboard(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Dashboard Analytics')
            ->assertSee('Grafik &amp; Statistik', false);

        $this->actingAs($viewer)
            ->get(route('analytics.index'))
            ->assertOk()
            ->assertSee('Distribusi Status K3');
    }

    public function test_pic_defaults_to_own_department_and_can_view_company_aggregate(): void
    {
        $pic = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();

        $response = $this->actingAs($pic)->get(route('analytics.index'));
        $response->assertOk();
        $this->assertSame($pic->department_id, $response->viewData('departmentId'));

        $aggregate = $this->actingAs($pic)->get(route('analytics.index', ['department_id' => '']));
        $aggregate->assertOk();
        $this->assertNull($aggregate->viewData('departmentId'));
    }

    public function test_analytics_counts_real_multi_incidents_per_day_accurately(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $deptTk = Department::where('code', 'TK')->firstOrFail();
        $deptQc = Department::where('code', 'QC')->firstOrFail();

        // PD: 2 hari OK (Jan) + 1 hari di Feb dengan 3 kejadian K3 dalam 1 hari!
        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-01-01',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-01-02',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        $pdFebRecord = SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-02-10',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        foreach (['08:15', '11:30', '15:45'] as $idx => $time) {
            SafetyIncident::create([
                'safety_record_id' => $pdFebRecord->id,
                'incident_time' => $time,
                'category' => SafetyRecord::STATUS_K3_ISSUE,
                'location' => 'Line '.($idx + 1),
                'notes' => 'Kecelakaan K3 ke-'.($idx + 1),
                'photo_path' => 'safety_photos/sample-'.($idx + 1).'.jpg',
                'created_by' => $admin->id,
            ]);
        }

        // TK: 1 hari di Jan dengan 1 K3 + 3 Lingkungan = 4 kejadian nyata (rank #1 di atas PD!)
        $tkJanRecord = SafetyRecord::create([
            'department_id' => $deptTk->id,
            'record_date' => '2026-01-05',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        SafetyIncident::create([
            'safety_record_id' => $tkJanRecord->id,
            'incident_time' => '09:00',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'location' => 'Panel Listrik',
            'notes' => 'Korsleting minor',
            'photo_path' => 'safety_photos/tk-k3.jpg',
            'created_by' => $admin->id,
        ]);
        foreach (['10:00', '13:00', '16:00'] as $idx => $time) {
            SafetyIncident::create([
                'safety_record_id' => $tkJanRecord->id,
                'incident_time' => $time,
                'category' => SafetyRecord::STATUS_ENV_ISSUE,
                'location' => 'Workshop',
                'notes' => 'Tumpahan oli '.($idx + 1),
                'photo_path' => 'safety_photos/tk-env-'.$idx.'.jpg',
                'created_by' => $admin->id,
            ]);
        }

        // QC: 6 hari OK di Jan (0 isu, kepatuhan tertinggi di Jan: 6/31 = 19.4%)
        for ($d = 1; $d <= 6; $d++) {
            SafetyRecord::create([
                'department_id' => $deptQc->id,
                'record_date' => sprintf('2026-01-%02d', $d),
                'overall_status' => SafetyRecord::STATUS_OK,
                'created_by' => $admin->id,
            ]);
        }

        // Test Tahunan (2026, semua departemen)
        $yearly = $this->actingAs($admin)
            ->getJson(route('analytics.data', ['year' => 2026]))
            ->assertOk()
            ->json();

        $this->assertSame(8, $yearly['kpi']['ok']); // 2 PD + 6 QC hari OK
        $this->assertSame(3, $yearly['kpi']['env_issue']); // 3 kejadian nyata Lingkungan
        $this->assertSame(4, $yearly['kpi']['k3_issue']); // 3 PD + 1 TK = 4 kejadian nyata K3
        $this->assertSame(10, $yearly['kpi']['filled']); // 8 OK + 1 PD Feb + 1 TK Jan = 10 hari terisi
        $this->assertSame(3, $yearly['monthly_trend']['k3_issue'][1]); // Feb harus catat 3 kejadian K3!
        $this->assertSame(3, $yearly['monthly_trend']['env_issue'][0]); // Jan catat 3 kejadian Lingkungan!
        $this->assertSame(1, $yearly['monthly_trend']['k3_issue'][0]); // Jan catat 1 kejadian K3!

        // Ranking isu: TK (4 kejadian) #1, PD (3 kejadian) #2
        $this->assertSame('TK', $yearly['department_issues'][0]['code']);
        $this->assertSame(4, $yearly['department_issues'][0]['total_issues']);
        $this->assertSame('PD', $yearly['department_issues'][1]['code']);
        $this->assertSame(3, $yearly['department_issues'][1]['total_issues']);

        // Test PD Februari: 1 hari terisi (1/28 = 3.6%), tapi mencatat 3 kejadian K3!
        $pdFeb = $this->actingAs($admin)
            ->getJson(route('analytics.data', ['year' => 2026, 'month' => 2, 'department_id' => $deptPd->id]))
            ->assertOk()
            ->json();

        $this->assertSame(3, $pdFeb['kpi']['k3_issue']);
        $this->assertSame(1, $pdFeb['kpi']['filled']);
        $this->assertSame(round((1 / 28) * 100, 1), $pdFeb['kpi']['completion_rate']);
    }

    public function test_analytics_returns_all_five_accident_charts_and_employment_status_breakdown(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $deptTk = Department::where('code', 'TK')->firstOrFail();

        // 2 laporan di PD (Jan & Feb): 1 Workplace LTI Tetap, 1 Commuting MTC Kontrak
        AccidentReport::create([
            'report_number' => 'LKK-202601-0001',
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'lti',
            'victim_name' => 'Budi Santoso',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'employment_status' => 'tetap',
            'area_location' => 'Line 1',
            'incident_date' => '2026-01-15',
            'incident_time' => '09:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Terjepit roller',
            'report_city' => 'Cikarang',
            'report_date' => '2026-01-15',
            'reporter_name' => 'PIC PD',
            'created_by' => $admin->id,
        ]);

        AccidentReport::create([
            'report_number' => 'LKK-202602-0002',
            'accident_classification' => 'commuting_accident',
            'accident_category' => 'mtc',
            'victim_name' => 'Siti Aminah',
            'victim_gender' => 'perempuan',
            'department_id' => $deptPd->id,
            'victim_position' => 'Helper',
            'employment_status' => 'kontrak',
            'area_location' => 'Jalan Raya Cikarang',
            'incident_date' => '2026-02-10',
            'incident_time' => '07:15',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Kecelakaan lalu lintas saat berangkat kerja',
            'report_city' => 'Cikarang',
            'report_date' => '2026-02-10',
            'reporter_name' => 'PIC PD',
            'created_by' => $admin->id,
        ]);

        // 1 laporan lama di TK (Jan) tanpa employment_status (null -> harus masuk bucket Belum Diisi)
        AccidentReport::create([
            'report_number' => 'LKK-202601-0003',
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'nearmiss',
            'victim_name' => 'Andi Wijaya',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptTk->id,
            'victim_position' => 'Teknisi',
            'employment_status' => null,
            'area_location' => 'Workshop',
            'incident_date' => '2026-01-20',
            'incident_time' => '14:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Kunci pas jatuh dari tangga',
            'report_city' => 'Cikarang',
            'report_date' => '2026-01-20',
            'reporter_name' => 'PIC TK',
            'created_by' => $admin->id,
        ]);

        // Verifikasi halaman index merender 5 canvas grafik kecelakaan
        $this->actingAs($admin)
            ->get(route('analytics.index', ['year' => 2026]))
            ->assertOk()
            ->assertSee('accClassificationCanvas')
            ->assertSee('accCategoryCanvas')
            ->assertSee('accByDeptCanvas')
            ->assertSee('accByMonthCanvas')
            ->assertSee('accByEmploymentCanvas');

        // Verifikasi payload JSON accident_charts
        $payload = $this->actingAs($admin)
            ->getJson(route('analytics.data', ['year' => 2026]))
            ->assertOk()
            ->json('accident_charts');

        $this->assertSame(3, $payload['classification']['total']);

        // 1. Klasifikasi: 2 Workplace, 1 Commuting
        $this->assertSame([2, 1], $payload['classification']['values']);

        // 2. Kategori: [fatality=0, lti=1, mtc=1, fac=0, nearmiss=1, property_damage=0]
        $this->assertSame([0, 1, 1, 0, 1, 0], $payload['category']['values']);

        // 3. Per Departemen: PD (2) urutan pertama, TK (1) urutan kedua
        $this->assertStringStartsWith('PD —', $payload['by_department']['labels'][0]);
        $this->assertSame(2, $payload['by_department']['totals'][0]);
        $this->assertSame(1, $payload['by_department']['workplace'][0]);
        $this->assertSame(1, $payload['by_department']['commuting'][0]);
        $this->assertStringStartsWith('TK —', $payload['by_department']['labels'][1]);
        $this->assertSame(1, $payload['by_department']['totals'][1]);

        // 4. Per Bulan: Jan = 2 workplace, Feb = 1 commuting, lainnya 0
        $this->assertSame(2, $payload['by_month']['workplace'][0]);
        $this->assertSame(0, $payload['by_month']['commuting'][0]);
        $this->assertSame(0, $payload['by_month']['workplace'][1]);
        $this->assertSame(1, $payload['by_month']['commuting'][1]);
        $this->assertSame(0, $payload['by_month']['workplace'][2]);

        // 5. Kategori / Status Kepegawaian: LTI Tetap = 1, MTC Kontrak = 1, Nearmiss Belum Diisi = 1
        $empDatasets = collect($payload['by_employment_status']['datasets'])->keyBy('label');
        $this->assertSame([0, 1, 0, 0, 0, 0], $empDatasets['Karyawan Tetap']['data']);
        $this->assertSame([0, 0, 1, 0, 0, 0], $empDatasets['Karyawan Kontrak']['data']);
        $this->assertSame([0, 0, 0, 0, 1, 0], $empDatasets['Belum Diisi']['data']);

        // Filter bulan = Januari: total harus 2 (PD LTI + TK Nearmiss)
        $janPayload = $this->actingAs($admin)
            ->getJson(route('analytics.data', ['year' => 2026, 'month' => 1]))
            ->assertOk()
            ->json('accident_charts');

        $this->assertSame(2, $janPayload['classification']['total']);
        $this->assertSame([2, 0], $janPayload['classification']['values']);
    }
}
