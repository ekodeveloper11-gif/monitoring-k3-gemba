<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Database\Seeders\DepartmentSeeder;
use Database\Seeders\SafetyStatusSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserCrudTest extends TestCase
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

    public function test_admin_can_full_crud_users(): void
    {
        $admin = User::where('email', 'admin@bevananda.co.id')->firstOrFail();
        $dept = Department::where('code', 'PD')->firstOrFail();

        // Read
        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee('Master Pengguna')
            ->assertSee('Hapus');

        // Create
        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Budi PIC Baru',
                'nik' => 'BM-999',
                'email' => 'budi.baru@bevananda.co.id',
                'phone' => '6281234567890',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'department_id' => $dept->id,
                'role' => User::ROLE_PIC,
                'receive_notifications' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $created = User::where('email', 'budi.baru@bevananda.co.id')->firstOrFail();

        // Update
        $this->actingAs($admin)
            ->put(route('users.update', $created), [
                'name' => 'Budi PIC Updated',
                'nik' => 'BM-999',
                'email' => 'budi.baru@bevananda.co.id',
                'phone' => '6281234567891',
                'department_id' => $dept->id,
                'role' => User::ROLE_PIC,
                'receive_notifications' => '1',
                'is_active' => '1',
            ])
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id' => $created->id,
            'name' => 'Budi PIC Updated',
        ]);

        // Delete
        $this->actingAs($admin)
            ->delete(route('users.destroy', $created))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $created->id]);
    }
}
