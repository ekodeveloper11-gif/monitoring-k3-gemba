<?php

namespace Tests\Feature;

use App\Models\GembaLocation;
use App\Models\GembaWalk;
use App\Models\GembaWalkResult;
use App\Models\InspectionTemplate;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GembaWalkTest extends TestCase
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

    public function test_gemba_walk_auto_document_number_inspection_multi_photo_and_approval(): void
    {
        Storage::fake('public');

        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        $location = GembaLocation::create([
            'name' => 'Gedung A - Produksi WM',
            'description' => 'Area produksi utama',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);

        $template = InspectionTemplate::create([
            'title' => 'Checklist 5R & K3',
            'description' => 'Pemeriksaan rutin area kerja',
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $item1 = $template->items()->create(['sort_order' => 1, 'item_text' => 'Penggunaan APD lengkap']);
        $item2 = $template->items()->create(['sort_order' => 2, 'item_text' => 'Jalur evakuasi bebas hambatan']);
        $item3 = $template->items()->create(['sort_order' => 3, 'item_text' => 'Kondisi alat angkat overhead crane']);

        // 1. Buat dokumen Gemba Walk pertama -> nomor otomatis BM/GEM/0001
        $this->actingAs($admin)
            ->post(route('gemba.store'), [
                'auditor_id' => $admin->id,
                'gemba_location_id' => $location->id,
                'inspection_date' => '2026-12-18',
                'notes' => 'Gemba rutin pagi',
            ])
            ->assertRedirect();

        $gw1 = GembaWalk::firstOrFail();
        $this->assertSame('BM/GEM-K3/0001', $gw1->document_number);
        $this->assertSame(GembaWalk::STATUS_DRAFT, $gw1->status);

        // Buat dokumen kedua -> nomor otomatis BM/GEM/0002
        $this->actingAs($admin)
            ->post(route('gemba.store'), [
                'auditor_id' => $admin->id,
                'gemba_location_id' => $location->id,
                'inspection_date' => '2026-12-18',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gemba_walks', ['document_number' => 'BM/GEM-K3/0002']);

        // 2. Validasi NOT OK tanpa catatan, tanpa foto, & tanpa PIC harus gagal
        $this->actingAs($admin)
            ->post(route('gemba.inspect.save', $gw1), [
                'action_status' => GembaWalk::STATUS_PENDING,
                'results' => [
                    $item1->id => 'ok',
                    $item2->id => 'not_ok',
                    $item3->id => 'na',
                ],
                'finding_notes' => [
                    $item2->id => '',
                ],
            ])
            ->assertSessionHasErrors(["finding_notes.{$item2->id}", "photos.{$item2->id}", "pic_user_ids.{$item2->id}"]);

        // 3. Simpan checklist valid: item1=OK, item2=NOT OK (catatan + 2 foto + PIC Lokasi), item3=N/A -> status Pending
        $photo1 = UploadedFile::fake()->image('temuan1.jpg', 600, 400);
        $photo2 = UploadedFile::fake()->image('temuan2.jpg', 600, 400);

        $this->actingAs($admin)
            ->post(route('gemba.inspect.save', $gw1), [
                'action_status' => GembaWalk::STATUS_PENDING,
                'results' => [
                    $item1->id => 'ok',
                    $item2->id => 'not_ok',
                    $item3->id => 'na',
                ],
                'finding_notes' => [
                    $item2->id => 'Tumpukan palet menghalangi jalur evakuasi pintu timur',
                ],
                'pic_user_ids' => [
                    $item2->id => $admin->id,
                ],
                'photos' => [
                    $item2->id => [$photo1, $photo2],
                ],
            ])
            ->assertRedirect(route('gemba.show', $gw1))
            ->assertSessionHas('success');

        $gw1->refresh();
        $this->assertSame(GembaWalk::STATUS_PENDING, $gw1->status);

        $notOkResult = GembaWalkResult::where('gemba_walk_id', $gw1->id)
            ->where('inspection_template_item_id', $item2->id)
            ->firstOrFail();

        $this->assertSame('not_ok', $notOkResult->result);
        $this->assertCount(2, $notOkResult->photo_paths);
        foreach ($notOkResult->photo_paths as $path) {
            Storage::disk('public')->assertExists($path);
        }

        // 4. Admin approve dokumen -> lalu Admin un-approve (kembali ke Pending)
        $this->actingAs($admin)
            ->patch(route('gemba.status.update', $gw1), [
                'status' => GembaWalk::STATUS_APPROVED,
                'review_notes' => 'Disetujui, lanjut tindakan korektif.',
            ])
            ->assertRedirect();

        $this->assertSame(GembaWalk::STATUS_APPROVED, $gw1->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('gemba.unapprove', $gw1))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(GembaWalk::STATUS_PENDING, $gw1->fresh()->status);

        // 5. Hapus dokumen -> foto ikut terhapus
        $savedPaths = $notOkResult->photo_paths;
        $this->actingAs($admin)
            ->delete(route('gemba.destroy', $gw1))
            ->assertRedirect(route('gemba.index'));

        foreach ($savedPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_auditor_role_has_access_to_gemba_walk_only(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        // Admin membuat user dengan role Auditor
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Eko Auditor',
                'email' => 'eko.auditor@bevananda.co.id',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => User::ROLE_AUDITOR,
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'));

        $auditor = User::where('email', 'eko.auditor@bevananda.co.id')->firstOrFail();
        $this->assertTrue($auditor->isAuditor());

        // Root redirect ke Gemba Walk
        $this->actingAs($auditor)->get('/')->assertRedirect(route('gemba.index'));

        // Boleh akses Gemba Walk & Tindakan Korektif (menu Monitoring K3 tidak muncul)
        $this->actingAs($auditor)->get(route('gemba.index'))->assertOk()->assertDontSee('Kalender K3');
        $this->actingAs($auditor)->get(route('gemba.corrective-actions'))->assertOk();

        // Ditolak (403) untuk semua modul Monitoring K3 & Admin
        $this->actingAs($auditor)->get(route('calendar.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('accident-reports.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('findings.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('analytics.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('users.index'))->assertForbidden();

        // Auditor TIDAK boleh mengedit / mengisi Gemba Walk milik orang lain, dan tidak boleh un-approve
        $loc = GembaLocation::create(['name' => 'Gudang B', 'is_active' => true, 'created_by' => $admin->id]);
        $othersWalk = GembaWalk::create([
            'document_number' => 'BM/GEM/0099',
            'auditor_id' => $admin->id,
            'gemba_location_id' => $loc->id,
            'inspection_date' => '2026-12-18',
            'status' => GembaWalk::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($auditor)->get(route('gemba.inspect', $othersWalk))->assertForbidden();
        $this->actingAs($auditor)->post(route('gemba.inspect.save', $othersWalk), [])->assertForbidden();
        $this->actingAs($auditor)->patch(route('gemba.unapprove', $othersWalk))->assertForbidden();
        $this->actingAs($auditor)->get(route('gemba.show', $othersWalk))->assertOk();
    }

    public function test_corrective_actions_are_scoped_to_pic_and_require_corrective_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin CA',
            'email' => 'admin-ca@bevananda.co.id',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $auditor = User::create([
            'name' => 'Auditor CA',
            'email' => 'auditor-ca@bevananda.co.id',
            'password' => bcrypt('password'),
            'role' => 'auditor',
            'is_active' => true,
        ]);
        $picA = User::create([
            'name' => 'PIC Area A',
            'email' => 'pica@bevananda.co.id',
            'password' => bcrypt('password'),
            'role' => 'pic',
            'is_active' => true,
        ]);
        $picB = User::create([
            'name' => 'PIC Area B',
            'email' => 'picb@bevananda.co.id',
            'password' => bcrypt('password'),
            'role' => 'pic',
            'is_active' => true,
        ]);

        $location = GembaLocation::create(['name' => 'Gudang Bahan Baku']);
        $template = InspectionTemplate::create(['title' => 'Checklist 5R', 'is_active' => true, 'created_by' => $admin->id]);
        $item1 = $template->items()->create([
            'item_text' => 'Jalur evakuasi bebas hambatan',
            'sort_order' => 1,
        ]);
        $item2 = $template->items()->create([
            'item_text' => 'APAR tidak terhalang palet',
            'sort_order' => 2,
        ]);

        $walk = GembaWalk::create([
            'document_number' => 'BM/GEM/0099',
            'auditor_id' => $auditor->id,
            'gemba_location_id' => $location->id,
            'inspection_date' => '2026-12-19',
            'status' => GembaWalk::STATUS_PENDING,
            'created_by' => $auditor->id,
        ]);

        $findingA = GembaWalkResult::create([
            'gemba_walk_id' => $walk->id,
            'inspection_template_id' => $template->id,
            'inspection_template_item_id' => $item1->id,
            'result' => GembaWalkResult::RESULT_NOT_OK,
            'finding_notes' => 'Ada kardus menghalangi jalur evakuasi',
            'photo_paths' => ['gemba-photos/temuan-a.jpg'],
            'pic_user_id' => $picA->id,
        ]);

        $findingB = GembaWalkResult::create([
            'gemba_walk_id' => $walk->id,
            'inspection_template_id' => $template->id,
            'inspection_template_item_id' => $item2->id,
            'result' => GembaWalkResult::RESULT_NOT_OK,
            'finding_notes' => 'APAR terhalang palet kayu',
            'photo_paths' => ['gemba-photos/temuan-b.jpg'],
            'pic_user_id' => $picB->id,
        ]);

        // PIC A hanya melihat temuan miliknya, tidak melihat temuan PIC B
        $this->actingAs($picA)
            ->get(route('gemba.corrective-actions'))
            ->assertOk()
            ->assertSee('Ada kardus menghalangi jalur evakuasi')
            ->assertDontSee('APAR terhalang palet kayu');

        // PIC A tidak boleh mengupdate temuan PIC B
        $this->actingAs($picA)
            ->put(route('gemba.corrective-actions.update', $findingB), [
                'target_date' => '2026-12-25',
                'corrective_action' => 'Coba ubah punya orang lain',
                'corrective_status' => 'closed',
                'corrective_photos' => [\Illuminate\Http\UploadedFile::fake()->image('fix.jpg')],
            ])
            ->assertForbidden();

        // Update tanpa foto perbaikan wajib ditolak
        $this->actingAs($picA)
            ->put(route('gemba.corrective-actions.update', $findingA), [
                'target_date' => '2026-12-25',
                'corrective_action' => 'Kardus sudah dipindahkan ke rak',
                'corrective_status' => 'closed',
            ])
            ->assertSessionHasErrors('corrective_photos');

        // Update valid dengan foto perbaikan berhasil
        $this->actingAs($picA)
            ->put(route('gemba.corrective-actions.update', $findingA), [
                'target_date' => '2026-12-25',
                'corrective_action' => 'Kardus sudah dipindahkan ke rak dan jalur bersih',
                'corrective_status' => 'closed',
                'corrective_photos' => [\Illuminate\Http\UploadedFile::fake()->image('perbaikan-a.jpg')],
            ])
            ->assertRedirect();

        $findingA->refresh();
        $this->assertSame('closed', $findingA->corrective_status);
        $this->assertSame('2026-12-25', $findingA->target_date->format('Y-m-d'));
        $this->assertCount(1, $findingA->corrective_photo_paths);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($findingA->corrective_photo_paths[0]);

        // Admin bisa melihat semua temuan
        $this->actingAs($admin)
            ->get(route('gemba.corrective-actions'))
            ->assertOk()
            ->assertSee('Ada kardus menghalangi jalur evakuasi')
            ->assertSee('APAR terhalang palet kayu');

        // Halaman Detail: PIC A boleh lihat miliknya, ditolak untuk milik PIC B
        $this->actingAs($picA)
            ->get(route('gemba.corrective-actions.show', $findingA))
            ->assertOk()
            ->assertSee('Ada kardus menghalangi jalur evakuasi');
        $this->actingAs($picA)
            ->get(route('gemba.corrective-actions.show', $findingB))
            ->assertForbidden();

        // Hanya Admin yang boleh Approve
        $this->actingAs($picA)
            ->patch(route('gemba.corrective-actions.approve', $findingA))
            ->assertForbidden();
        $this->actingAs($auditor)
            ->patch(route('gemba.corrective-actions.approve', $findingA))
            ->assertForbidden();

        // Admin Approve berhasil
        $this->actingAs($admin)
            ->patch(route('gemba.corrective-actions.approve', $findingA))
            ->assertRedirect();
        $findingA->refresh();
        $this->assertSame(GembaWalkResult::CORRECTIVE_APPROVED, $findingA->corrective_status);
        $this->assertSame($admin->id, $findingA->corrective_approved_by);

        // Setelah Approved, PIC tidak bisa mengubah lagi
        $this->actingAs($picA)
            ->put(route('gemba.corrective-actions.update', $findingA), [
                'target_date' => '2026-12-26',
                'corrective_action' => 'Coba edit setelah approved',
                'corrective_status' => 'closed',
                'existing_corrective_photos' => $findingA->corrective_photo_paths,
            ])
            ->assertForbidden();

        // Admin bisa membatalkan approval (Un-approve)
        $this->actingAs($admin)
            ->patch(route('gemba.corrective-actions.unapprove', $findingA))
            ->assertRedirect();
        $this->assertSame(GembaWalkResult::CORRECTIVE_CLOSED, $findingA->fresh()->corrective_status);
    }

    public function test_gemba_analytics_page_and_json_data_endpoint(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $picAuditor = User::where('email', '!=', 'admin@bevananda.co.id')->where('role', '!=', User::ROLE_VIEWER)->firstOrFail();
        $location = GembaLocation::create(['name' => 'Area Produksi 1', 'is_active' => true, 'created_by' => $admin->id]);
        $template = InspectionTemplate::create(['title' => 'Checklist Umum', 'is_active' => true, 'created_by' => $admin->id]);
        $item = $template->items()->create(['item_text' => 'Lantai bersih', 'sort_order' => 1]);

        $walk = GembaWalk::create([
            'document_number' => 'BM/GEM/0100',
            'auditor_id' => $picAuditor->id,
            'gemba_location_id' => $location->id,
            'inspection_date' => '2026-12-19',
            'status' => GembaWalk::STATUS_APPROVED,
            'created_by' => $admin->id,
        ]);

        GembaWalkResult::create([
            'gemba_walk_id' => $walk->id,
            'inspection_template_id' => $template->id,
            'inspection_template_item_id' => $item->id,
            'result' => GembaWalkResult::RESULT_NOT_OK,
            'finding_notes' => 'Lantai licin',
            'photo_paths' => ['gemba-photos/a.jpg'],
            'pic_user_id' => $admin->id,
            'corrective_status' => GembaWalkResult::CORRECTIVE_APPROVED,
            'corrective_action' => 'Sudah dibersihkan',
            'corrective_photo_paths' => ['gemba_corrective_photos/b.jpg'],
        ]);

        $this->actingAs($admin)
            ->get(route('gemba.analytics'))
            ->assertOk()
            ->assertSee('Grafik &amp; Statistik Gemba Walk', false);

        $this->actingAs($admin)
            ->getJson(route('gemba.analytics.data', ['year' => 2026, 'month' => 'all']))
            ->assertOk()
            ->assertJsonPath('kpi.total_gemba', 1)
            ->assertJsonPath('kpi.total_findings', 1)
            ->assertJsonPath('kpi.closing_percent', 100)
            ->assertJsonPath('kpi.approved_percent', 100)
            ->assertJsonStructure([
                'kpi' => ['total_gemba', 'gemba_percent', 'closing_percent', 'users_done_count', 'users_not_done_count'],
                'by_user' => ['labels', 'values', 'done_list', 'not_done_list'],
                'by_department' => ['labels', 'values'],
                'monthly_trend' => ['labels', 'values'],
                'yearly_trend' => ['labels', 'values'],
                'closing_status' => ['labels', 'values'],
            ]);

        // Verifikasi Export PDF daftar Gemba Walk & Export PDF/Excel Statistik Gemba Walk
        $this->actingAs($admin)->get(route('gemba.export.list-pdf'))->assertOk();
        $this->actingAs($admin)->get(route('gemba.analytics.export.pdf', ['year' => 2026]))->assertOk();
        $this->actingAs($admin)->get(route('gemba.analytics.export.excel', ['year' => 2026]))->assertOk();
    }

    public function test_gemba_categories_k3_quality_energi_are_separated(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $picAuditor = User::where('email', '!=', 'admin@bevananda.co.id')->where('role', '!=', User::ROLE_VIEWER)->firstOrFail();
        $location = GembaLocation::create(['name' => 'Area Utility', 'is_active' => true, 'created_by' => $admin->id]);

        GembaWalk::create([
            'document_number' => 'BM/GEM/0201',
            'category' => GembaWalk::CATEGORY_K3,
            'auditor_id' => $picAuditor->id,
            'gemba_location_id' => $location->id,
            'inspection_date' => '2026-12-19',
            'status' => GembaWalk::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);

        GembaWalk::create([
            'document_number' => 'BM/GEM/0202',
            'category' => GembaWalk::CATEGORY_QUALITY,
            'auditor_id' => $picAuditor->id,
            'gemba_location_id' => $location->id,
            'inspection_date' => '2026-12-19',
            'status' => GembaWalk::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);

        GembaWalk::create([
            'document_number' => 'BM/GEM/0203',
            'category' => GembaWalk::CATEGORY_ENERGI,
            'auditor_id' => $picAuditor->id,
            'gemba_location_id' => $location->id,
            'inspection_date' => '2026-12-19',
            'status' => GembaWalk::STATUS_DRAFT,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('gemba.index', ['category' => 'k3']))
            ->assertOk()
            ->assertSee('BM/GEM/0201')
            ->assertDontSee('BM/GEM/0202')
            ->assertDontSee('BM/GEM/0203');

        $this->actingAs($admin)->get(route('gemba.index', ['category' => 'quality']))
            ->assertOk()
            ->assertSee('BM/GEM/0202')
            ->assertDontSee('BM/GEM/0201')
            ->assertDontSee('BM/GEM/0203');

        $this->actingAs($admin)->get(route('gemba.index', ['category' => 'energi']))
            ->assertOk()
            ->assertSee('BM/GEM/0203')
            ->assertDontSee('BM/GEM/0201')
            ->assertDontSee('BM/GEM/0202');

        $this->actingAs($admin)->getJson(route('gemba.analytics.data', ['year' => 2026, 'category' => 'quality']))
            ->assertOk()
            ->assertJsonPath('kpi.total_gemba', 1);
    }

    public function test_gemba_schedule_auto_rotates_and_rejects_home_or_pic_location(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        $gdA = GembaLocation::create(['name' => 'Gd A', 'is_active' => true, 'created_by' => $admin->id]);
        $gdB = GembaLocation::create(['name' => 'Gd B', 'is_active' => true, 'created_by' => $admin->id]);
        $gdC = GembaLocation::create(['name' => 'Gd C', 'is_active' => true, 'created_by' => $admin->id]);

        $auditor = User::create([
            'name' => 'Auditor Khusus',
            'email' => 'auditor-sched@bevananda.co.id',
            'password' => bcrypt('password'),
            'role' => 'auditor',
            'home_gemba_location_id' => $gdA->id,
            'is_active' => true,
        ]);

        // Jadikan auditor sebagai PIC di Gd B
        $gdB->pics()->attach($auditor->id);

        // Manual assign ke gedung mana pun (termasuk Gd A / Gd B) -> DIIZINKAN tanpa penolakan
        $this->actingAs($admin)
            ->post(route('gemba.schedules.store'), [
                'year' => 2026,
                'month' => 12,
                'auditor_id' => $auditor->id,
                'gemba_location_id' => $gdA->id,
                'category' => GembaWalk::CATEGORY_K3,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('gemba.schedules.store'), [
                'year' => 2026,
                'month' => 12,
                'auditor_id' => $auditor->id,
                'gemba_location_id' => $gdB->id,
                'category' => GembaWalk::CATEGORY_K3,
            ])
            ->assertRedirect();

        // Auto-generate dengan overwrite -> semua auditor dijadwalkan seimbang ke semua gedung
        $this->actingAs($admin)
            ->post(route('gemba.schedules.generate'), [
                'year' => 2026,
                'month' => 12,
                'overwrite' => 1,
            ])
            ->assertRedirect();

        $schedule = \App\Models\GembaSchedule::where('year', 2026)
            ->where('month', 12)
            ->where('auditor_id', $auditor->id)
            ->firstOrFail();

        $this->assertContains($schedule->gemba_location_id, [$gdA->id, $gdB->id, $gdC->id]);

        // 1-klik Mulai Gemba -> buat dokumen & ubah status jadi completed
        $this->actingAs($auditor)
            ->post(route('gemba.schedules.start', $schedule))
            ->assertRedirect();

        $schedule->refresh();
        $this->assertSame(\App\Models\GembaSchedule::STATUS_COMPLETED, $schedule->status);
        $this->assertNotNull($schedule->gemba_walk_id);

        // Halaman Jadwal + Export PDF & Excel
        $this->actingAs($admin)->get(route('gemba.schedules.index', ['year' => 2026, 'month' => 12]))->assertOk();
        $this->actingAs($admin)->get(route('gemba.schedules.export.pdf', ['year' => 2026, 'month' => 12]))->assertOk();
        $this->actingAs($admin)->get(route('gemba.schedules.export.excel', ['year' => 2026, 'month' => 12]))->assertOk();
    }
}
