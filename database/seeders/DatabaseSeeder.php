<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DepartmentSeeder::class,
            SafetyStatusSeeder::class,
            NotificationSettingSeeder::class,
            UserSeeder::class,
        ]);
    }
}
