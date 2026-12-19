<?php

namespace Tests\Feature;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\User;
use App\Notifications\AccidentReportNotification;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\NotificationSettingSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccidentReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([
            DepartmentSeeder::class,
            SafetyStatusSeeder::class,
            NotificationSettingSeeder::class,
            UserSeeder::class,
        ]);
    }

    public function test_admin_can_crud_accident_report_and_print_bm_f_wm_12_pdf(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        // Cek halaman create memuat bagian A-G dan kontak darurat P2K3
        $this->actingAs($admin)
            ->get(route('accident-reports.create'))
            ->assertOk()
            ->assertSee('BM-F-WM-12 R02')
            ->assertSee('Roni Soebagja')
            ->assertSee('0858-9219-1503')
            ->assertSee('Sabik Kurniawan')
            ->assertSee('0857-1798-4047');

        Notification::fake();

        // Store laporan baru dengan using_ppe = 0 & 3 foto lampiran (multi-foto!)
        $storeResp = $this->actingAs($admin)->post(route('accident-reports.store'), [
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'lti',
            'victim_name' => 'Budi Santoso',
            'victim_birth_date' => '1992-05-14',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator Produksi',
            'area_location' => 'Line 2 Mesin TRT',
            'incident_date' => '2026-12-17',
            'incident_time' => '10:30',
            'shift' => 'I',
            'injured_body_part' => 'Tangan kanan',
            'using_ppe' => '0',
            'no_ppe_reason' => 'Sarung tangan sedang dilepas saat setel mesin',
            'lost_time_value' => 2,
            'lost_time_unit' => 'hari',
            'damaged_property' => 'Cover sensor mesin',
            'estimated_loss' => 750000,
            'chronology_and_root_cause' => 'Korban menyetel mesin tanpa LOTO sehingga jari terjepit.',
            'corrective_action' => 'Korban dibawa ke klinik dan mesin dimatikan.',
            'preventive_action' => 'Briefing ulang prosedur LOTO dan wajib APD.',
            'witness_1' => 'Andi Wijaya',
            'witness_2' => 'Dedi Kurniawan',
            'existing_photos' => [''],
            'photos' => [
                UploadedFile::fake()->image('lkk-1.jpg', 800, 600),
                UploadedFile::fake()->image('lkk-2.jpg', 800, 600),
                UploadedFile::fake()->image('lkk-3.jpg', 800, 600),
            ],
            'report_city' => 'Cikarang',
            'report_date' => '2026-12-17',
            'reporter_name' => 'Admin MR',
            'supervisor_name' => 'Kepala Produksi',
            'p2k3_reviewer_name' => 'Roni Soebagja',
        ]);

        $report = AccidentReport::firstOrFail();
        $storeResp->assertRedirect(route('accident-reports.show', $report));
        $this->assertStringStartsWith('LKK/BM/2026/12/', $report->report_number);
        $this->assertFalse($report->using_ppe);
        $this->assertCount(3, $report->all_photo_paths);
        foreach ($report->all_photo_paths as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // Pastikan notifikasi AccidentReportNotification otomatis terkirim (WA, Email + 3 lampiran foto, In-App)
        Notification::assertSentTo($admin, AccidentReportNotification::class);
        $notif = new AccidentReportNotification($report, $admin);
        $mail = $notif->toMail($admin);
        $wa = $notif->toWhatsApp($admin);
        $this->assertCount(3, $mail->attachments);
        $this->assertStringContainsString('Budi Santoso', $wa['message']);
        $this->assertStringContainsString('Lost Time Injury (LTI)', $wa['message']);
        $this->assertNotNull($wa['photo_path']);
        $this->assertCount(2, $wa['extra_photos']);

        // Detail & Index
        $this->actingAs($admin)
            ->get(route('accident-reports.show', $report))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Lost Time Injury (LTI)');

        $indexHtml = $this->actingAs($admin)
            ->get(route('accident-reports.index'))
            ->assertOk()
            ->assertSee($report->report_number)
            ->getContent();

        // Pastikan urutan menu pada <nav>: Kalender K3 diikuti langsung Laporan Kecelakaan Kerja
        $navStart = strpos($indexHtml, '<nav');
        $posCal = strpos($indexHtml, 'Kalender K3', $navStart);
        $posLkk = strpos($indexHtml, 'Laporan Kecelakaan Kerja', $navStart);
        $posFindings = strpos($indexHtml, 'Rekap Temuan', $navStart);
        $this->assertNotFalse($navStart);
        $this->assertNotFalse($posCal);
        $this->assertNotFalse($posLkk);
        $this->assertNotFalse($posFindings);
        $this->assertTrue($posCal < $posLkk && $posLkk < $posFindings);

        // Print PDF resmi BM-F-WM-12 R02
        $pdf = $this->actingAs($admin)
            ->get(route('accident-reports.print', $report))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        // Update
        $this->actingAs($admin)->put(route('accident-reports.update', $report), [
            'report_number' => $report->report_number,
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'mtc',
            'victim_name' => 'Budi Santoso',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator Senior',
            'area_location' => 'Line 2 Mesin TRT',
            'incident_date' => '2026-12-17',
            'incident_time' => '10:30',
            'using_ppe' => '1',
            'chronology_and_root_cause' => 'Kronologi diperbarui.',
            'report_city' => 'Cikarang',
            'report_date' => '2026-12-17',
            'reporter_name' => 'Admin MR',
        ])->assertRedirect(route('accident-reports.show', $report));

        $report->refresh();
        $this->assertSame('mtc', $report->accident_category);
        $this->assertTrue($report->using_ppe);
        $this->assertNull($report->no_ppe_reason);

        // Delete
        $this->actingAs($admin)
            ->delete(route('accident-reports.destroy', $report))
            ->assertRedirect(route('accident-reports.index'));
        $this->assertDatabaseCount('accident_reports', 0);
    }

    public function test_rbac_viewer_is_read_only_and_pic_is_scoped_to_own_department(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $picPd = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();
        $deptMr = Department::where('code', 'MR')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        $mrReport = AccidentReport::create([
            'report_number' => 'LKK/BM/2026/12/001',
            'accident_classification' => 'commuting_accident',
            'accident_category' => 'fac',
            'victim_name' => 'Staf MR',
            'victim_gender' => 'perempuan',
            'department_id' => $deptMr->id,
            'victim_position' => 'Staff ISO',
            'area_location' => 'Jalan Raya Cikarang',
            'incident_date' => '2026-12-17',
            'incident_time' => '07:45',
            'using_ppe' => true,
            'chronology_and_root_cause' => 'Terjatuh dari motor saat hujan.',
            'report_city' => 'Cikarang',
            'report_date' => '2026-12-17',
            'reporter_name' => 'Admin MR',
            'created_by' => $admin->id,
        ]);

        // Viewer bisa index, show, dan print PDF, tapi dilarang create/edit/delete
        $this->actingAs($viewer)->get(route('accident-reports.index'))->assertOk();
        $this->actingAs($viewer)->get(route('accident-reports.show', $mrReport))->assertOk();
        $this->actingAs($viewer)->get(route('accident-reports.print', $mrReport))->assertOk();
        $this->actingAs($viewer)->get(route('accident-reports.create'))->assertForbidden();
        $this->actingAs($viewer)->delete(route('accident-reports.destroy', $mrReport))->assertForbidden();

        // PIC PD tidak boleh edit/delete laporan milik departemen MR
        $this->actingAs($picPd)->get(route('accident-reports.edit', $mrReport))->assertForbidden();
        $this->actingAs($picPd)->delete(route('accident-reports.destroy', $mrReport))->assertForbidden();

        // PIC PD bisa membuat laporan untuk departemen PD (dan wajib mengisi no_ppe_reason jika using_ppe = 0)
        $this->actingAs($picPd)->post(route('accident-reports.store'), [
            'accident_classification' => 'workplace_incident',
            'accident_category' => 'nearmiss',
            'victim_name' => 'Operator PD',
            'victim_gender' => 'laki_laki',
            'department_id' => $deptPd->id,
            'victim_position' => 'Operator',
            'area_location' => 'Line 1',
            'incident_date' => '2026-12-17',
            'incident_time' => '09:00',
            'using_ppe' => '0',
            'no_ppe_reason' => '',
            'chronology_and_root_cause' => 'Hampir tertimpa kardus.',
            'report_city' => 'Cikarang',
            'report_date' => '2026-12-17',
            'reporter_name' => $picPd->name,
        ])->assertSessionHasErrors(['no_ppe_reason']);
    }

    public function test_create_form_prefills_from_safety_incident_id(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        $record = SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-16',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        $incident = SafetyIncident::create([
            'safety_record_id' => $record->id,
            'incident_time' => '13:45',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'k3_category' => 'property_damage',
            'location' => 'Loading Dock',
            'notes' => 'Forklift menyenggol tiang rak',
            'photo_path' => 'safety_photos/forklift.jpg',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('accident-reports.create', ['safety_incident_id' => $incident->id]))
            ->assertOk()
            ->assertSee('Loading Dock')
            ->assertSee('Forklift menyenggol tiang rak');
    }
}
