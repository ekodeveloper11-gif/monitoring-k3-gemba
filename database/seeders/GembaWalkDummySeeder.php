<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\GembaLocation;
use App\Models\GembaWalk;
use App\Models\GembaWalkResult;
use App\Models\InspectionTemplate;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class GembaWalkDummySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        if (! $admin) {
            return;
        }

        // Pastikan ada lokasi aktif
        $locations = GembaLocation::active()->get();
        if ($locations->isEmpty()) {
            $defaultLocations = [
                'Gedung A - Produksi WM',
                'Gedung B - Produksi Finishing',
                'Gudang Bahan Baku',
                'Area Workshop Maintenance',
                'Area Loading Dock',
                'Area Utility & Panel Listrik',
            ];
            foreach ($defaultLocations as $locName) {
                GembaLocation::create([
                    'name' => $locName,
                    'description' => 'Area operasional PT. Bevananda Mustika',
                    'is_active' => true,
                    'created_by' => $admin->id,
                ]);
            }
            $locations = GembaLocation::active()->get();
        }

        // Pastikan ada template & item pemeriksaan
        $templates = InspectionTemplate::with('items')->where('is_active', true)->get();
        if ($templates->isEmpty() || $templates->every(fn ($t) => $t->items->isEmpty())) {
            $tpl = InspectionTemplate::create([
                'title' => 'Checklist 5R & Keselamatan Area Kerja',
                'description' => 'Pemeriksaan rutin kebersihan, APD, jalur evakuasi, dan pengaman mesin.',
                'is_active' => true,
                'created_by' => $admin->id,
            ]);
            $defaultItems = [
                'Jalur evakuasi dan akses APAR bebas dari hambatan',
                'Pekerja menggunakan APD sesuai standar area',
                'Kotak panel listrik tertutup rapat dan terkunci',
                'Lantai area kerja bersih, kering, dan tidak licin',
                'Pengaman mesin (safety guard) terpasang dengan baik',
            ];
            foreach ($defaultItems as $idx => $text) {
                $tpl->items()->create([
                    'item_text' => $text,
                    'sort_order' => $idx + 1,
                ]);
            }
            $templates = InspectionTemplate::with('items')->where('is_active', true)->get();
        }

        $activeUsers = User::where('is_active', true)->orderBy('id')->get();
        $departments = Department::where('is_active', true)->get();

        // Sisakan 1-2 user tanpa gemba agar daftar "Belum Melakukan Gemba" terlihat informatif
        $auditorPool = $activeUsers->count() > 2
            ? $activeUsers->slice(0, $activeUsers->count() - 2)->values()
            : $activeUsers;

        $picPool = $activeUsers;

        $findingNotesList = [
            'Terdapat tumpukan palet menghalangi akses menuju APAR.',
            'Pintu panel listrik ditemukan tidak terkunci setelah perbaikan.',
            'Tumpahan oli ringan di sekitar mesin produksi perlu segera dibersihkan.',
            'Beberapa operator belum menggunakan sarung tangan anti-gores.',
            'Kabel ekstensi melintang di jalur pejalan kaki tanpa pelindung.',
            'Label bahan kimia B3 pada jerigen sudah pudar dan perlu diganti.',
            'Safety guard pada conveyor samping sedikit longgar.',
            'Lampu penerangan di lorong gudang redup/mati 1 titik.',
        ];

        $correctiveActionsList = [
            'Palet sudah dipindahkan ke zona penyimpanan dan garis batas dicat ulang.',
            'Panel listrik sudah dikunci kembali dan kunci diserahkan ke tim Maintenance.',
            'Tumpahan oli sudah dibersihkan menggunakan spill kit dan kebocoran diperbaiki.',
            'Sudah dilakukan briefing singkat dan pembagian sarung tangan baru kepada operator.',
            'Kabel sudah dirapikan melalui jalur atas (cable tray) agar tidak menghalangi jalan.',
            'Label B3 dan MSDS baru sudah ditempel sesuai standar ISO 14001.',
            'Baut safety guard sudah dikencangkan dan dicek ulang oleh teknisi.',
            'Lampu LED baru sudah dipasang dan pencahayaan kembali normal.',
        ];

        // Cari nomor urut terakhir agar tidak bentrok
        $lastNum = GembaWalk::query()
            ->pluck('document_number')
            ->map(function ($doc) {
                if (preg_match('/(\d+)$/', (string) $doc, $m)) {
                    return (int) $m[1];
                }

                return 0;
            })
            ->max() ?? 0;

        // Distribusi 50 data: 32 di 2026 (Jan-Des), 10 di 2025, 8 di 2024
        $dates = [];
        for ($i = 0; $i < 32; $i++) {
            $month = ($i % 12) + 1;
            $day = min(28, (($i * 3) % 27) + 1);
            $dates[] = Carbon::create(2026, $month, $day);
        }
        for ($i = 0; $i < 10; $i++) {
            $month = ($i % 10) + 2;
            $day = min(28, (($i * 5) % 25) + 2);
            $dates[] = Carbon::create(2025, $month, $day);
        }
        for ($i = 0; $i < 8; $i++) {
            $month = ($i % 8) + 3;
            $day = min(28, (($i * 4) % 24) + 3);
            $dates[] = Carbon::create(2024, $month, $day);
        }

        $walkStatuses = [
            GembaWalk::STATUS_APPROVED,
            GembaWalk::STATUS_APPROVED,
            GembaWalk::STATUS_APPROVED,
            GembaWalk::STATUS_PENDING,
            GembaWalk::STATUS_DRAFT,
        ];

        $correctiveStatuses = [
            GembaWalkResult::CORRECTIVE_APPROVED,
            GembaWalkResult::CORRECTIVE_APPROVED,
            GembaWalkResult::CORRECTIVE_CLOSED,
            GembaWalkResult::CORRECTIVE_IN_PROGRESS,
            GembaWalkResult::CORRECTIVE_OPEN,
        ];

        foreach ($dates as $idx => $date) {
            $lastNum++;
            $docNumber = sprintf('BM/GEM/%04d', $lastNum);

            $auditor = $auditorPool[$idx % $auditorPool->count()];
            $location = $locations[$idx % $locations->count()];
            $department = $departments->isNotEmpty()
                ? $departments[$idx % $departments->count()]
                : null;
            $walkStatus = $walkStatuses[$idx % count($walkStatuses)];

            $walk = GembaWalk::create([
                'document_number' => $docNumber,
                'auditor_id' => $auditor->id,
                'department_id' => $department?->id,
                'gemba_location_id' => $location->id,
                'inspection_date' => $date->format('Y-m-d'),
                'status' => $walkStatus,
                'notes' => 'Inspeksi rutin Gemba Walk K3 & 5R area ' . $location->name,
                'created_by' => $auditor->id,
            ]);

            $template = $templates[$idx % $templates->count()];
            $items = $template->items->take(3);

            foreach ($items as $itemIdx => $item) {
                // Sekitar 1 temuan NOT OK per dokumen (item pertama pada mayoritas dokumen)
                $isNotOk = ($itemIdx === 0 && ($idx % 5 !== 4));

                if (! $isNotOk) {
                    GembaWalkResult::create([
                        'gemba_walk_id' => $walk->id,
                        'inspection_template_id' => $template->id,
                        'inspection_template_item_id' => $item->id,
                        'result' => $itemIdx === 2 && ($idx % 4 === 0)
                            ? GembaWalkResult::RESULT_NA
                            : GembaWalkResult::RESULT_OK,
                    ]);

                    continue;
                }

                $cStatus = $correctiveStatuses[$idx % count($correctiveStatuses)];
                $pic = $picPool[($idx + 1) % $picPool->count()];
                $hasAction = in_array($cStatus, [
                    GembaWalkResult::CORRECTIVE_IN_PROGRESS,
                    GembaWalkResult::CORRECTIVE_CLOSED,
                    GembaWalkResult::CORRECTIVE_APPROVED,
                ], true);

                GembaWalkResult::create([
                    'gemba_walk_id' => $walk->id,
                    'inspection_template_id' => $template->id,
                    'inspection_template_item_id' => $item->id,
                    'result' => GembaWalkResult::RESULT_NOT_OK,
                    'finding_notes' => $findingNotesList[$idx % count($findingNotesList)],
                    'photo_paths' => [],
                    'pic_user_id' => $pic->id,
                    'target_date' => $date->copy()->addDays(7)->format('Y-m-d'),
                    'corrective_action' => $hasAction ? $correctiveActionsList[$idx % count($correctiveActionsList)] : null,
                    'corrective_photo_paths' => [],
                    'corrective_status' => $cStatus,
                    'corrective_updated_by' => $hasAction ? $pic->id : null,
                    'corrective_completed_at' => in_array($cStatus, [GembaWalkResult::CORRECTIVE_CLOSED, GembaWalkResult::CORRECTIVE_APPROVED], true)
                        ? $date->copy()->addDays(5)
                        : null,
                    'corrective_approved_by' => $cStatus === GembaWalkResult::CORRECTIVE_APPROVED ? $admin->id : null,
                    'corrective_approved_at' => $cStatus === GembaWalkResult::CORRECTIVE_APPROVED ? $date->copy()->addDays(6) : null,
                ]);
            }
        }
    }
}
