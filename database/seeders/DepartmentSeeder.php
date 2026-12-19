<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'MR', 'name' => 'Management Representative', 'description' => 'Wakil Manajemen ISO, K3 & Sistem Mutu PT. Bevananda Mustika'],
            ['code' => 'DK', 'name' => 'Dokumen Kontrol', 'description' => 'Pengendalian dokumen mutu, SOP, dan rekaman K3'],
            ['code' => 'PD', 'name' => 'Produksi', 'description' => 'Operasional lantai produksi dan manufaktur'],
            ['code' => 'PB', 'name' => 'Pembelian', 'description' => 'Pengadaan bahan baku, sparepart, dan APD'],
            ['code' => 'PJ', 'name' => 'Penjualan', 'description' => 'Pemasaran, layanan pelanggan, dan penjualan'],
            ['code' => 'QC', 'name' => 'Quality Control', 'description' => 'Inspeksi kualitas produk dan standar mutu'],
            ['code' => 'TK', 'name' => 'Teknik', 'description' => 'Pemeliharaan mesin, utilitas, dan fasilitas pabrik'],
            ['code' => 'HR', 'name' => 'Human Resource / HRD', 'description' => 'Pengelolaan SDM, pelatihan K3, dan kepersonaliaan'],
            ['code' => 'PC', 'name' => 'PPIC', 'description' => 'Production Planning and Inventory Control'],
            ['code' => 'GD', 'name' => 'Gudang', 'description' => 'Penyimpanan material, barang jadi, dan logistik internal'],
            ['code' => 'TS', 'name' => 'Technical Support', 'description' => 'Dukungan teknis produk dan layanan lapangan'],
            ['code' => 'AI', 'name' => 'Audit Internal', 'description' => 'Audit kepatuhan sistem manajemen mutu, K3, dan lingkungan'],
            ['code' => 'FA', 'name' => 'Finance & Accounting', 'description' => 'Keuangan, akuntansi, dan pelaporan anggaran'],
        ];

        foreach ($departments as $dept) {
            Department::updateOrCreate(
                ['code' => $dept['code']],
                [
                    'name' => $dept['name'],
                    'description' => $dept['description'],
                    'is_active' => true,
                    'show_in_calendar' => true,
                    'show_in_gemba' => true,
                ]
            );
        }
    }
}
