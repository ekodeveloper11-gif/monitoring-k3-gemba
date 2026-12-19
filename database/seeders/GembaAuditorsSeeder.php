<?php

namespace Database\Seeders;

use App\Models\GembaLocation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GembaAuditorsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        // Pastikan 5 gedung standar tersedia di Master Lokasi
        $buildingNames = [
            'AO' => 'Gd A Office',
            'A' => 'Gd A',
            'B' => 'Gd B',
            'C' => 'Gd C',
            'D' => 'Gd D',
        ];

        $locationIds = [];
        foreach ($buildingNames as $code => $name) {
            $loc = GembaLocation::firstOrCreate(
                ['name' => $name],
                [
                    'description' => 'Area gedung PT. Bevananda Mustika',
                    'is_active' => true,
                    'created_by' => $admin?->id,
                ]
            );
            $locationIds[$code] = $loc->id;
        }

        $auditors = [
            ['name' => 'Agus Riyanto', 'email' => 'riyan@bevananda.com', 'ged' => 'D'],
            ['name' => 'Wawan Herwanto', 'email' => 'wawan@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Roni Ramha', 'email' => 'roniramha@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Widiyati', 'email' => 'widi@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Jongky Sunanto', 'email' => 'jongky@bevananda.com', 'ged' => 'D'],
            ['name' => 'Andre Setiawan', 'email' => 'andre@bevananda.com', 'ged' => 'D'],
            ['name' => 'Indra Prasetia', 'email' => 'indra@bevananda.com', 'ged' => 'D'],
            ['name' => 'Rini Putri', 'email' => 'rini@bevananda.com', 'ged' => 'D'],
            ['name' => 'Iyan Setiawan', 'email' => 'iyan@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Resy Bangun Wijaya', 'email' => 'resy@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Aris Setiawan', 'email' => 'aris@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Angger Haris', 'email' => 'angger@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Herry Lazuardy', 'email' => 'herry@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Bambang Kuswoyo', 'email' => 'bambang@bevananda.com', 'ged' => 'C'],
            ['name' => 'Asep Suherman', 'email' => 'asep@bevananda.com', 'ged' => 'C'],
            ['name' => 'Budi Irawan', 'email' => 'budi@bevananda.com', 'ged' => 'C'],
            ['name' => 'Anang Wahyudi', 'email' => 'anang@bevananda.com', 'ged' => 'D'],
            ['name' => 'Ato Patoni', 'email' => 'ato@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Topan Eka', 'email' => 'topan@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Sugiyarto', 'email' => 'sugi@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Hari Sani', 'email' => 'hari@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Sri Kuncoro', 'email' => 'kuncoro@bevananda.com', 'ged' => 'B'],
            ['name' => 'Diky Setiawan', 'email' => 'diky@bevananda.com', 'ged' => 'B'],
            ['name' => 'Roni Hermansah', 'email' => 'roni@bevananda.com', 'ged' => 'B'],
            ['name' => 'Dhany Marliyanto', 'email' => 'dhany@bevananda.com', 'ged' => 'B'],
            ['name' => 'Farid Afandy', 'email' => 'farid@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Eri Kusnandar', 'email' => 'eri@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Sutoyo', 'email' => 'sutoyo@bevananda.com', 'ged' => 'B'],
            ['name' => 'M. Zuhdi', 'email' => 'didik@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Hana Nur Hafizhah', 'email' => 'hana@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Yuseliani', 'email' => 'yusel@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Hendra Budiana', 'email' => 'hendra@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Sabik Kurniawan', 'email' => 'sabik@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Agus Kuntarto', 'email' => 'ak@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Choerul', 'email' => 'erul@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Tommy', 'email' => 'tommy@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Rindang Mekarsasi', 'email' => 'sasi@bevananda.com', 'ged' => 'D'],
            ['name' => 'Bhakti Wibowo', 'email' => 'wibowo@bevananda.com', 'ged' => 'B'],
            ['name' => 'Zulpicar Wicaksono', 'email' => 'zulpicar@bevananda.com', 'ged' => 'AO'],
            ['name' => 'Eko Apriliyani', 'email' => 'eko@gmail.com', 'ged' => 'AO'],
            ['name' => 'Yusuf', 'email' => 'yusuf@bevananda.com', 'ged' => 'B'],
            ['name' => 'Restu', 'email' => 'restu@bevananda.com', 'ged' => 'AO'],
        ];

        $passwordHash = Hash::make('Beva1234');
        $created = 0;
        $updated = 0;

        foreach ($auditors as $row) {
            $email = strtolower(trim($row['email']));
            $homeLocId = $locationIds[$row['ged']] ?? null;

            $existing = User::where('email', $email)->first();
            if ($existing) {
                $existing->update([
                    'name' => $row['name'],
                    'home_gemba_location_id' => $homeLocId,
                    'is_active' => true,
                ]);
                $updated++;
            } else {
                User::create([
                    'name' => $row['name'],
                    'email' => $email,
                    'password' => $passwordHash,
                    'role' => User::ROLE_AUDITOR,
                    'home_gemba_location_id' => $homeLocId,
                    'is_active' => true,
                    'receive_notifications' => true,
                ]);
                $created++;
            }
        }

        $this->command?->info("GembaAuditorsSeeder selesai: {$created} auditor baru ditambahkan, {$updated} user diperbarui.");
    }
}
