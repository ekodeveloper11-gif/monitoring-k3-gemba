<?php

namespace Tests\Feature;

use App\Models\GembaLocation;
use App\Models\InspectionTemplate;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GembaMastersCrudTest extends TestCase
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

    public function test_only_admin_can_access_gemba_masters(): void
    {
        $pic = User::where('email', 'pic.pd@bevananda.co.id')->firstOrFail();
        $viewer = User::where('email', 'viewer@bevananda.co.id')->firstOrFail();

        $this->actingAs($pic)->get(route('gemba.locations'))->assertForbidden();
        $this->actingAs($viewer)->get(route('gemba.inspection-items'))->assertForbidden();
    }

    public function test_admin_can_crud_master_lokasi(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        // Create
        $this->actingAs($admin)
            ->post(route('gemba.locations.store'), [
                'name' => 'Gedung A - Line Produksi WM',
                'description' => 'Area mesin wiremesh dan pengelasan',
                'is_active' => '1',
            ])
            ->assertRedirect(route('gemba.locations'))
            ->assertSessionHas('success');

        $loc = GembaLocation::where('name', 'Gedung A - Line Produksi WM')->firstOrFail();

        // Read
        $this->actingAs($admin)
            ->get(route('gemba.locations'))
            ->assertOk()
            ->assertSee('Gedung A - Line Produksi WM');

        // Update
        $this->actingAs($admin)
            ->put(route('gemba.locations.update', $loc), [
                'name' => 'Gedung A - Line WM Utama',
                'description' => 'Keterangan diperbarui',
                'is_active' => '1',
            ])
            ->assertRedirect(route('gemba.locations'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gemba_locations', [
            'id' => $loc->id,
            'name' => 'Gedung A - Line WM Utama',
        ]);

        // Delete
        $this->actingAs($admin)
            ->delete(route('gemba.locations.destroy', $loc))
            ->assertRedirect(route('gemba.locations'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('gemba_locations', ['id' => $loc->id]);
    }

    public function test_admin_can_crud_master_item_pemeriksaan_with_multiple_items(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();

        // Create dengan 3 item pemeriksaan
        $this->actingAs($admin)
            ->post(route('gemba.inspection-items.store'), [
                'title' => 'Keselamatan Kerja & APD',
                'description' => 'Checklist harian kepatuhan APD dan housekeeping',
                'is_active' => '1',
                'items' => [
                    'Pekerja menggunakan helm & sepatu safety',
                    'APAR tidak terhalang dan masih berlaku',
                    'Jalur evakuasi bersih dari barang',
                ],
            ])
            ->assertRedirect(route('gemba.inspection-items'))
            ->assertSessionHas('success');

        $tpl = InspectionTemplate::with('items')->where('title', 'Keselamatan Kerja & APD')->firstOrFail();
        $this->assertCount(3, $tpl->items);

        // Read
        $this->actingAs($admin)
            ->get(route('gemba.inspection-items'))
            ->assertOk()
            ->assertSee('Keselamatan Kerja &amp; APD', false)
            ->assertSee('APAR tidak terhalang dan masih berlaku');

        // Update menjadi 2 item
        $this->actingAs($admin)
            ->put(route('gemba.inspection-items.update', $tpl), [
                'title' => 'Keselamatan Kerja & APD (Revisi)',
                'description' => 'Deskripsi revisi',
                'is_active' => '1',
                'items' => [
                    'Pekerja menggunakan APD lengkap',
                    'Kabel listrik rapi & tidak terkelupas',
                ],
            ])
            ->assertRedirect(route('gemba.inspection-items'))
            ->assertSessionHas('success');

        $tpl->refresh()->load('items');
        $this->assertSame('Keselamatan Kerja & APD (Revisi)', $tpl->title);
        $this->assertCount(2, $tpl->items);

        // Delete (cascade hapus items)
        $this->actingAs($admin)
            ->delete(route('gemba.inspection-items.destroy', $tpl))
            ->assertRedirect(route('gemba.inspection-items'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('inspection_templates', ['id' => $tpl->id]);
        $this->assertDatabaseCount('inspection_template_items', 0);
    }
}
