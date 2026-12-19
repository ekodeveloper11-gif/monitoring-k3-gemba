<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\User;
use App\Notifications\SafetyIssueNotification;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\NotificationSettingSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiIncidentTest extends TestCase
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

    public function test_multi_incidents_recalculate_overall_status_and_send_separate_notifications(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        // 1. Tambah kejadian pertama: Oranye (env_issue) — tidak butuh k3_category
        $res1 = $this->actingAs($admin)->postJson(route('safety-incidents.store'), [
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-17',
            'incident_time' => '08:30',
            'category' => SafetyRecord::STATUS_ENV_ISSUE,
            'location' => 'Mesin TRT',
            'notes' => 'Tetesan oli hidrolik',
            'photo' => UploadedFile::fake()->image('bukti1.jpg', 600, 400),
        ]);

        $res1->assertCreated()
            ->assertJsonPath('record.overall_status', 'env_issue')
            ->assertJsonPath('record.incidents_count', 1)
            ->assertJsonPath('incident.k3_category', null);

        $incident1Id = $res1->json('incident.id');

        // 2. Tambah kejadian kedua pada tanggal SAMA: Merah (k3_issue) dengan kategori keparahan LTI
        $res2 = $this->actingAs($admin)->postJson(route('safety-incidents.store'), [
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-17',
            'incident_time' => '14:15',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'k3_category' => 'lti',
            'location' => 'Area Forklift',
            'notes' => 'Operator terpeleset saat angkat pallet',
            'photo' => UploadedFile::fake()->image('bukti2.jpg', 600, 400),
        ]);

        $res2->assertCreated()
            ->assertJsonPath('record.overall_status', 'k3_issue')
            ->assertJsonPath('record.incidents_count', 2)
            ->assertJsonPath('incident.k3_category', 'lti')
            ->assertJsonPath('incident.k3_category_label', 'Lost Time Injury (LTI)');

        $incident2Id = $res2->json('incident.id');
        $incident2 = SafetyIncident::findOrFail($incident2Id);

        // Pastikan notifikasi dikirim 2 kali terpisah & menyertakan tingkat keparahan K3 di WA, Email, & DB
        $notifications = $admin->fresh()->notifications()->get();
        $this->assertSame(2, $notifications->count());
        $k3Notif = $notifications->first(fn ($n) => ($n->data['safety_incident_id'] ?? null) === $incident2Id);
        $this->assertNotNull($k3Notif);
        $this->assertSame('Lost Time Injury (LTI)', $k3Notif->data['k3_category_label']);

        $notification = new SafetyIssueNotification($incident2, $admin);
        $waPayload = $notification->toWhatsApp($admin);
        $mailMessage = $notification->toMail($admin);

        $this->assertStringContainsString('Lost Time Injury (LTI)', $waPayload['message']);
        $this->assertStringContainsString('Lost Time Injury (LTI)', $mailMessage->subject);
        $this->assertStringContainsString('Lost Time Injury (LTI)', implode(' ', $mailMessage->introLines));

        // Coba override manual ke OK saat masih ada kejadian -> harus ditolak 422
        $this->actingAs($admin)->postJson(route('safety-records.store'), [
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-17',
            'overall_status' => SafetyRecord::STATUS_OK,
        ])->assertStatus(422);

        // 3. Hapus kejadian K3 -> status harian turun otomatis ke env_issue
        $this->actingAs($admin)
            ->deleteJson(route('safety-incidents.destroy', $incident2Id))
            ->assertOk()
            ->assertJsonPath('record.overall_status', 'env_issue')
            ->assertJsonPath('record.incidents_count', 1);

        // 4. Hapus kejadian terakhir -> status harian kembali ok
        $this->actingAs($admin)
            ->deleteJson(route('safety-incidents.destroy', $incident1Id))
            ->assertOk()
            ->assertJsonPath('record.overall_status', 'ok')
            ->assertJsonPath('record.incidents_count', 0);
    }

    public function test_photo_and_k3_category_are_mandatory_for_k3_issue(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        $this->actingAs($admin)->postJson(route('safety-incidents.store'), [
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-17',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'notes' => 'Tanpa foto dan tanpa kategori K3 harus gagal',
        ])->assertStatus(422)->assertJsonValidationErrors(['photo', 'k3_category']);
    }

    public function test_findings_log_and_pdf_excel_exports_include_k3_category_and_valid_pdf_binary(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $deptPd = Department::where('code', 'PD')->firstOrFail();

        $record = SafetyRecord::create([
            'department_id' => $deptPd->id,
            'record_date' => '2026-12-17',
            'overall_status' => SafetyRecord::STATUS_OK,
            'created_by' => $admin->id,
        ]);

        SafetyIncident::create([
            'safety_record_id' => $record->id,
            'incident_time' => '09:10',
            'category' => SafetyRecord::STATUS_ENV_ISSUE,
            'location' => 'Area Limbah B3',
            'notes' => 'Drum limbah bocor',
            'photo_path' => 'safety_photos/inc1.jpg',
            'created_by' => $admin->id,
        ]);

        SafetyIncident::create([
            'safety_record_id' => $record->id,
            'incident_time' => '15:20',
            'category' => SafetyRecord::STATUS_K3_ISSUE,
            'k3_category' => 'nearmiss',
            'location' => 'Line 3',
            'notes' => 'Kabel terkelupas hampir tersentuh operator',
            'photo_path' => 'safety_photos/inc2.jpg',
            'created_by' => $admin->id,
        ]);

        // Cek halaman Log Temuan menampilkan Kategori K3 & anti-flicker dark mode script
        $this->actingAs($admin)
            ->get(route('findings.index'))
            ->assertOk()
            ->assertSee('Area Limbah B3')
            ->assertSee('Nearmiss')
            ->assertSee('Ekspor PDF')
            ->assertSee("localStorage.getItem('theme') === 'dark'", false);

        // Cek ekspor Excel Log Temuan menyertakan kolom Kategori K3
        $this->actingAs($admin)
            ->get(route('export.findings', ['format' => 'excel']))
            ->assertOk()
            ->assertSee('Kategori K3 (Keparahan)')
            ->assertSee('Nearmiss')
            ->assertSee('09:10 WIB')
            ->assertSee('15:20 WIB');

        // Cek ekspor PDF Log Temuan menghasilkan file PDF valid (%PDF-)
        $pdfFindings = $this->actingAs($admin)
            ->get(route('export.findings', ['format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfFindings->getContent());

        // Cek ekspor PDF Kalender menghasilkan file PDF valid (%PDF-)
        $pdfCalendar = $this->actingAs($admin)
            ->get(route('export.calendar', ['department_id' => $deptPd->id, 'month' => 12, 'year' => 2026, 'format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfCalendar->getContent());
    }
}
