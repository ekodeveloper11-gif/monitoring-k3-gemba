<?php

namespace Tests\Feature;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\MonthlyManHour;
use App\Models\NotificationSetting;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\User;
use App\Services\SafetyMetricsService;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarPrintAndTvTest extends TestCase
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

    public function test_calendar_all_mode_aggregates_priority_status_and_department_progress(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $deptTk = Department::where('code', 'TK')->firstOrFail();
        $deptQc = Department::where('code', 'QC')->firstOrFail();

        // Tanggal 10: PD = OK, TK = Isu K3 (2 kejadian) -> status gabungan harus Merah (k3_issue), reported_count = 2
        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-10',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        $tkRec = SafetyRecord::create([
            'department_id' => $deptTk->id,
            'record_date' => '2026-12-10',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        SafetyIncident::create([
            'safety_record_id' => $tkRec->id,
            'incident_time' => '09:30',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'k3_category' => 'fac',
            'location' => 'Workshop',
            'notes' => 'Tergores plat besi',
            'photo_path' => 'safety_photos/tk-1.jpg',
            'created_by' => $admin->id,
        ]);
        SafetyIncident::create([
            'safety_record_id' => $tkRec->id,
            'incident_time' => '14:00',
            'category' => SafetyRecord::STATUS_ENV_ISSUE,
            'location' => 'Gudang Oli',
            'notes' => 'Ceceran oli ringan',
            'photo_path' => 'safety_photos/tk-2.jpg',
            'created_by' => $admin->id,
        ]);

        // Tanggal 11: QC = OK -> status gabungan Hijau (ok), reported_count = 1
        SafetyRecord::create([
            'department_id' => $deptQc->id,
            'record_date' => '2026-12-11',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('calendar.index', ['department_id' => 'all', 'month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('ALL — Semua Departemen')
            ->assertSee('Cetak / PDF')
            ->assertSee('Mode TV');

        $data = $this->actingAs($admin)
            ->getJson(route('calendar.data', ['department_id' => 'all', 'month' => 12, 'year' => 2026]))
            ->assertOk()
            ->json();

        $this->assertTrue($data['is_all_mode']);
        $day10 = collect($data['days'])->firstWhere('date', '2026-12-10');
        $day11 = collect($data['days'])->firstWhere('date', '2026-12-11');

        $this->assertSame(2, $day10['reported_count']);
        $this->assertSame('k3_issue', $day10['record']['overall_status']);
        $this->assertSame(2, $day10['record']['incidents_count']);

        $this->assertSame(1, $day11['reported_count']);
        $this->assertSame('ok', $day11['record']['overall_status']);
    }

    public function test_calendar_print_a4_landscape_works_for_all_and_single_department(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        $rec = SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-15',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);
        SafetyIncident::create([
            'safety_record_id' => $rec->id,
            'incident_time' => '10:15',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'k3_category' => 'nearmiss',
            'location' => 'Line 2',
            'notes' => 'Hampir terpeleset air hujan',
            'photo_path' => 'safety_photos/pd-1.jpg',
            'created_by' => $admin->id,
        ]);

        // Mode ALL
        $this->actingAs($admin)
            ->get(route('calendar.print', ['department' => 'all', 'month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee('size: A4 landscape', false)
            ->assertSee('PT. BEVANANDA MUSTIKA')
            ->assertSee('ALL — Semua Departemen')
            ->assertSee('Hampir terpeleset air hujan');

        // Mode 1 Departemen
        $this->actingAs($admin)
            ->get(route('calendar.print', ['department' => $deptPd->id, 'month' => 12, 'year' => 2026]))
            ->assertOk()
            ->assertSee($deptPd->code.' — '.$deptPd->name);
    }

    public function test_tv_kiosk_mode_renders_and_returns_live_auto_refresh_payload(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $today = now();

        MonthlyManHour::create([
            'year' => $today->year,
            'month' => $today->month,
            'department_id' => null,
            'total_employees' => 250,
            'total_man_hours' => 45000,
            'created_by' => $admin->id,
        ]);

        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => $today->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('calendar.tv'))
            ->assertOk()
            ->assertSee('Hari Tanpa LTI / Fatality')
            ->assertSee('Safe Man-Hours')
            ->assertSee('Progres Pengisian Hari Ini')
            ->assertSee('Home');

        $payload = $this->actingAs($admin)
            ->getJson(route('calendar.tv.data'))
            ->assertOk()
            ->json();

        $this->assertTrue($payload['calendar']['is_all_mode']);
        $this->assertArrayHasKey('days_without_lti', $payload);
        $this->assertEquals(45000, $payload['safe_man_hours']['value']);
        $this->assertSame(1, $payload['today']['reported']);
        $this->assertGreaterThanOrEqual(13, $payload['today']['total']);
        $this->assertNotEmpty($payload['today']['departments']);
    }

    public function test_public_tv_route_accessible_without_login(): void
    {
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => now()->format('Y-m-d'),
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        auth()->logout();

        $this->get(route('tv'))
            ->assertOk()
            ->assertSee('Hari Tanpa LTI / Fatality')
            ->assertSee(route('tv.data'), false)
            ->assertSee(route('login'), false);

        $this->getJson(route('tv.data'))
            ->assertOk()
            ->assertJsonPath('calendar.is_all_mode', true)
            ->assertJsonStructure(['calendar', 'days_without_lti', 'safe_man_hours', 'today', 'recent_incidents']);
    }

    public function test_days_without_lti_calculates_baseline_streaks_and_dynamic_tones(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();
        $deptTk = Department::where('code', 'TK')->firstOrFail();
        $service = app(SafetyMetricsService::class);

        // 1. Admin mengatur baseline date 60 hari lalu -> nihil LTI, 60 hari, tone emerald
        $baseline = now()->subDays(60)->format('Y-m-d');
        $this->actingAs($admin)
            ->put(route('settings.notifications.update'), [
                'in_app_enabled' => '1',
                'email_enabled' => '1',
                'notify_on_env_issue' => '1',
                'notify_on_k3_issue' => '1',
                'lti_baseline_date' => $baseline,
            ])
            ->assertRedirect();

        NotificationSetting::clearCache();
        $noLti = $service->calculateDaysWithoutLti(null);
        $this->assertFalse($noLti['has_lti']);
        $this->assertSame(60, $noLti['days']);
        $this->assertSame('emerald', $noLti['tone']);
        $this->assertSame(60, $noLti['best_record']);

        // 2. Tambah Commuting Accident berkategori Fatality HARI INI -> TIDAK BOLEH mereset hitungan hari!
        AccidentReport::create([
            'report_number' => 'LKK-TEST-COMMUTING-TODAY',
            'accident_classification' => 'commuting_accident',
            'accident_category' => 'fatality',
            'victim_name' => 'Karyawan Commuting',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'area_location' => 'Jalan Raya Cikarang',
            'incident_date' => now()->format('Y-m-d'),
            'incident_time' => '07:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Kecelakaan lalu lintas berangkat kerja (commuting)',
            'report_city' => 'Cikarang',
            'report_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Admin',
            'created_by' => $admin->id,
        ]);

        $stillSafe = $service->calculateDaysWithoutLti(null);
        $this->assertFalse($stillSafe['has_lti']);
        $this->assertSame(60, $stillSafe['days']);
        $this->assertSame('emerald', $stillSafe['tone']);
        $this->assertSame('baseline', $stillSafe['last_lti_source']);
        $this->assertSame($baseline, $stillSafe['last_lti_iso']);
        $this->assertNotNull($stillSafe['last_lti_date_formatted']);
        $this->assertStringStartsWith('LTI terakhir (Work Accident): ', $stillSafe['subtext']);

        // 3. Tambah Work Accident LTI di PD 10 hari lalu -> perusahaan & PD menjadi 10 hari (tone amber), source = 'report', rekor tetap 50 hari (dari baseline ke LTI)
        AccidentReport::create([
            'report_number' => 'LKK-TEST-LTI-10D',
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'lti',
            'victim_name' => 'Operator A',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'area_location' => 'Line 1',
            'incident_date' => now()->subDays(10)->format('Y-m-d'),
            'incident_time' => '09:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'LTI uji 10 hari lalu',
            'report_city' => 'Cikarang',
            'report_date' => now()->subDays(10)->format('Y-m-d'),
            'reporter_name' => 'Admin',
            'created_by' => $admin->id,
        ]);

        $amberState = $service->calculateDaysWithoutLti(null);
        $this->assertTrue($amberState['has_lti']);
        $this->assertSame(10, $amberState['days']);
        $this->assertSame('amber', $amberState['tone']);
        $this->assertSame(50, $amberState['best_record']);
        $this->assertSame('report', $amberState['last_lti_source']);
        $this->assertSame((int) now()->subDays(10)->year, $amberState['last_lti_year']);
        $this->assertSame((int) now()->subDays(10)->month, $amberState['last_lti_month']);
        $this->assertSame((int) now()->subDays(10)->day, $amberState['last_lti_day']);
        $this->assertSame($deptPd->id, $amberState['last_lti_department_id']);
        $this->assertNotNull($amberState['last_lti_report_id']);
        $this->assertNotNull($amberState['last_lti_calendar_url']);

        // Verifikasi melompat ke last_lti_calendar_url memuat departemen, highlight_date, dan accident_reports di modal
        $this->actingAs($admin)
            ->get($amberState['last_lti_calendar_url'])
            ->assertOk()
            ->assertSee('Telusuri Kejadian')
            ->assertSee('Lihat Form BM-F-WM-12 R02')
            ->assertSee('LKK-TEST-LTI-10D');

        // Departemen TK belum pernah LTI -> tetap 60 hari (emerald)!
        $tkState = $service->calculateDaysWithoutLti($deptTk->id);
        $this->assertFalse($tkState['has_lti']);
        $this->assertSame(60, $tkState['days']);
        $this->assertSame('emerald', $tkState['tone']);

        // 3. Tambah Fatality hari ini di PD -> reset ke 0 hari (tone red)
        AccidentReport::create([
            'report_number' => 'LKK-TEST-FAT-TODAY',
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'fatality',
            'victim_name' => 'Operator B',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'area_location' => 'Line 1',
            'incident_date' => now()->format('Y-m-d'),
            'incident_time' => '10:00',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Fatality uji hari ini',
            'report_city' => 'Cikarang',
            'report_date' => now()->format('Y-m-d'),
            'reporter_name' => 'Admin',
            'created_by' => $admin->id,
        ]);

        $redState = $service->calculateDaysWithoutLti(null);
        $this->assertSame(0, $redState['days']);
        $this->assertSame('red', $redState['tone']);
        $this->assertSame('0 Hari', $redState['display']);
    }
}
