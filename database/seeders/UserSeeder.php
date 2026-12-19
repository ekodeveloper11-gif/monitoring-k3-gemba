<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $mrDept = Department::where('code', 'MR')->first();
        $pdDept = Department::where('code', 'PD')->first();

        $users = [
            [
                'name' => 'Admin MR (Management Representative)',
                'nik' => 'BM-0001',
                'email' => 'admin@bevananda.co.id',
                'phone' => '6281200000001',
                'password' => Hash::make('password123'),
                'department_id' => $mrDept?->id,
                'role' => User::ROLE_ADMIN,
                'receive_notifications' => true,
                'is_active' => true,
            ],
            [
                'name' => 'PIC Produksi',
                'nik' => 'BM-0101',
                'email' => 'pic.pd@bevananda.co.id',
                'phone' => '6281200000002',
                'password' => Hash::make('password123'),
                'department_id' => $pdDept?->id,
                'role' => User::ROLE_PIC,
                'receive_notifications' => true,
                'is_active' => true,
            ],
            [
                'name' => 'Manajemen Viewer',
                'nik' => 'BM-0201',
                'email' => 'viewer@bevananda.co.id',
                'phone' => '6281200000003',
                'password' => Hash::make('password123'),
                'department_id' => $mrDept?->id,
                'role' => User::ROLE_VIEWER,
                'receive_notifications' => false,
                'is_active' => true,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
