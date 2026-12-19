<?php

namespace Database\Seeders;

use App\Models\AccidentReport;
use App\Models\Department;
use App\Models\SafetyIncident;
use App\Models\SafetyRecord;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Accident2026ExcelSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first()
            ?? User::first();

        if (! $admin) {
            $this->command?->error('Tidak ditemukan user di database. Jalankan UserSeeder terlebih dahulu.');

            return;
        }

        // Ambil departemen aktif (dan fallback seluruh departemen jika diperlukan)
        $activeDepts = Department::active()->get();
        $deptsByCode = $activeDepts->keyBy('code');

        $resolveDept = function (string $departemen) use ($deptsByCode, $activeDepts): Department {
            $key = strtolower(trim($departemen));

            $code = match (true) {
                str_contains($key, 'operas') => 'OPR',
                str_contains($key, 'gudang') => 'GD',
                str_contains($key, 'teknik') => 'TK',
                str_contains($key, 'pvc') || str_contains($key, 'chainlink') || str_contains($key, 'razor') => 'PD3',
                str_contains($key, 'bronjong') => 'PD2',
                str_contains($key, 'wm') => 'PD1',
                default => 'PD1',
            };

            return $deptsByCode->get($code)
                ?? Department::where('code', $code)->first()
                ?? $activeDepts->first();
        };

        // 14 Kejadian Kecelakaan Kerja dari Excel BM-F-MR-13-R01 (Revisi dengan kolom Departemen & Bagian)
        // Catatan: Baris 4 (09/04/25) & Baris 5 (17/04/25) memiliki No Laporan IV/2026 dan Hari Kamis/Jum'at yang cocok 100% dengan tahun 2026.
        $rows = [
            [
                'report_number' => '01/IT/I/2026',
                'victim_name' => 'EKO APRILIANI',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Operasioanal',
                'bagian' => 'IT',
                'victim_position' => 'Staff IT',
                'incident_date' => '2026-01-09',
                'incident_time' => '12:40',
                'shift' => 'I',
                'category' => 'lti',
                'lost_hours' => 35,
                'lost_days' => 5,
                'area_location' => 'Depan Area Pabrik (Bagian IT)',
                'chronology' => 'Pada jam istirahat, Korban hendak menyebrang jalan untuk membeli makanan, pada saat itu terdapat mobil/truk sedang parkir sehingga korban tidak mengetahui adanya pengendara motor dari arah timur, sehingga korban ditabrak oleh pengendara motor. Penanganan pertama: Dilarikan ke Rumah Sakit EMC.',
                'corrective_action' => 'Sudah mengajukan ke pihak kawasan penambahan speed bump di depan area pabrik',
                'preventive_action' => 'Dibuatkan rambu penyebrangan pejalan kaki',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Mitra
            ],
            [
                'report_number' => '02/GD/I/2026',
                'victim_name' => 'FIRMAN',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Gudang',
                'bagian' => 'Gudang',
                'victim_position' => 'Driver / Gudang',
                'incident_date' => '2026-01-22',
                'incident_time' => '10:49',
                'shift' => 'I',
                'category' => 'property_damage',
                'lost_hours' => 0,
                'lost_days' => 60,
                'area_location' => 'Jalan Tol',
                'chronology' => 'Mobil tabrakan beruntun di jalan tol, truk dari arah belakang mengalami rem blong. Sehingga menabrak mobil operasional dan menabrak mobil didepannya lagi, supir dan penumpang tidak mengalami cidera. Penanganan pertama: Mobil dibawa ke bengkel untuk di claim asuransi.',
                'corrective_action' => 'Memastikan kondisi tidak aman di area sekitar',
                'preventive_action' => 'Memastikan kondisi fisik fit, membawa surat surat lengkap',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '03/PD/III/2026',
                'victim_name' => 'NOVI WIDODO',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi PVC, Chainlink, KD & Razor',
                'bagian' => 'Produksi PVC, Chainlink, KD & Razor',
                'victim_position' => 'Operator Produksi PVC, Chainlink, KD & Razor',
                'incident_date' => '2026-02-11',
                'incident_time' => '15:45',
                'shift' => 'II',
                'category' => 'mtc',
                'lost_hours' => 7,
                'lost_days' => 0,
                'area_location' => 'Jl. Jati 2 Blok J5 No. 12',
                'chronology' => 'Pada jam 15.45 di Jl. Jati 2 Blok J5 No. 12 mengalami kecelakaan tunggal dikarenakan mengantuk / micro sleep. Penanganan pertama: Dilarikan ke Rumah Sakit EMC.',
                'corrective_action' => 'Istirahat (menepi di jalan jika mengantuk), lakukan peregangan badan agar badan segar kembali, pastikan kondisi fisik harus fit',
                'preventive_action' => 'Istirahat yang cukup di rumah sebelum bekerja',
                'classification' => 'commuting_accident',
                'employment_status' => 'kontrak',
            ],
            [
                'report_number' => '04/PD/IV/2026',
                'victim_name' => 'M. DAVID SETAWAN',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Operasioanal',
                'bagian' => 'Production Project',
                'victim_position' => 'Operator Production Project',
                'incident_date' => '2026-04-09',
                'incident_time' => '09:00',
                'shift' => 'I',
                'category' => 'mtc',
                'lost_hours' => 3,
                'lost_days' => 0,
                'area_location' => 'Area Production Project',
                'chronology' => 'Ada pengerjaan pemotongan HSS menggunakan gerinda tetapi hanya menggunakan APD kacamata biasa, keesokan harinya masuk kerja seperti biasa tetapi mata bagian kiri merah, kemudian ijin ke klinik. Ada gram yang keluar setelah bangun tidur, kemudian jam 20.00 David melakukan pemeriksaan kembali ke UGD dan dirujuk ke dokter spesialis mata untuk pemeriksaan lebih lanjut. Penanganan pertama: Periksa ke klinik.',
                'corrective_action' => 'Memastikan saat bekerja menggunakan APD sesuai peruntukannya (Kacamata safety)',
                'preventive_action' => 'Berkoordinasi dengan Pihak Outsource (BCP) terkait APD karyawannya',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '05/GD/IV/2026',
                'victim_name' => 'YOGI PRABOWO',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Gudang',
                'bagian' => 'Gudang',
                'victim_position' => 'Driver / Gudang',
                'incident_date' => '2026-04-17',
                'incident_time' => '16:31',
                'shift' => 'I',
                'category' => 'property_damage',
                'lost_hours' => 0,
                'lost_days' => 60,
                'area_location' => 'Gedung D ke Gedung A',
                'chronology' => 'Akan melakukan pemindahan barang dari Gedung D ke Gedung A, kondisi gerbang tertutup dan sudah klakson berkali-kali dengan maksud gerbang dibukakan, kendaraan sudah di rem tangan sampai full, lalu berinisiatif untuk membuka pintu gerbang dan turun dari kendaraan dengan posisi pintu terbuka. Setelah pintu gerbang dibuka tanpa disadari kendaraan jalan sendiri dan menabrak mobil customer bagian ban dan bak. Penanganan pertama: Dibawa ke bengkel untuk diperbaiki.',
                'corrective_action' => 'Tidak membuka gerbang sendiri',
                'preventive_action' => 'Mengupdate SOP',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '06/PD/V/2026',
                'victim_name' => 'UMAR RAMADANI',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi PVC, Chainlink, KD & Razor',
                'bagian' => 'Produksi PVC, Chainlink, KD & Razor',
                'victim_position' => 'Operator Produksi PVC, Chainlink, KD & Razor',
                'incident_date' => '2026-05-08',
                'incident_time' => '10:10',
                'shift' => 'I',
                'category' => 'mtc',
                'lost_hours' => 5.5,
                'lost_days' => 0,
                'area_location' => 'Area Produksi Razor',
                'chronology' => 'Saat mengikat Razor yang sudah jadi, bagian tangan kanan tersangkut dan reflek menarik tangan kanan yang mengakibatkan luka robek di bagian ibu jari. Penanganan pertama: Dilakukan pertolongan pertama dengan P3K.',
                'corrective_action' => 'Briefing safety setiap awal shift, dan review APD khususnya gloves untuk razor',
                'preventive_action' => 'Trial Gloves untuk razor',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '07/PD/V/2026',
                'victim_name' => 'AGUM GUMELAR',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi Bronjong',
                'bagian' => 'Produksi Bronjong',
                'victim_position' => 'Operator Produksi Bronjong',
                'incident_date' => '2026-05-08',
                'incident_time' => '17:15',
                'shift' => 'I',
                'category' => 'lti',
                'lost_hours' => 0,
                'lost_days' => 10,
                'area_location' => 'Jalan Pulang Kerja (ATM Bank BRI)',
                'chronology' => 'Pada saat pulang kerja ybs sedang berbelok menuju ATM Bank BRI, dari arah berlawanan ada sepeda motor dengan kecepatan tinggi lalu menabrak sepeda motor yang dikendarai oleh ybs mengakibatkan ybs terpental dan jatuh sehingga mengakibatkan cidera pada bagian wajah / muka. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => 'Awareness berkendara',
                'preventive_action' => 'Memberikan training safety riding',
                'classification' => 'commuting_accident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '08/PD/V/2026',
                'victim_name' => 'SUHARDI',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi Bronjong',
                'bagian' => 'Produksi Bronjong',
                'victim_position' => 'Operator Produksi Bronjong',
                'incident_date' => '2026-05-12',
                'incident_time' => '00:30',
                'shift' => 'II',
                'category' => 'lti',
                'lost_hours' => null,
                'lost_days' => null,
                'area_location' => 'Pertigaan Sebelum Lampu Merah SGC',
                'chronology' => 'Korban pulang kerja shift 2, dalam perjalanan tepatnya di pertigaan sebelum lampu merah SGC, tiba-tiba motor dari arah depan belok ke kanan ke pertigaan secara mendadak, lalu dengan reflek korban berusaha menghindar namun tidak bisa, alhasil terjadilah laka lantas. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => 'Briefing tiap awal shift dan sosialisasi terkait Safety riding',
                'preventive_action' => "Sosialisasi safety\nPengajuan training safety riding",
                'classification' => 'commuting_accident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '09/PD/V/2026',
                'victim_name' => 'RAIHAN AHMAD FAUZI',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi Bronjong',
                'bagian' => 'Produksi Bronjong',
                'victim_position' => 'Operator Produksi Bronjong',
                'incident_date' => '2026-05-23',
                'incident_time' => '06:30',
                'shift' => 'I',
                'category' => 'lti',
                'lost_hours' => null,
                'lost_days' => null,
                'area_location' => 'Jalan Berangkat Kerja',
                'chronology' => 'Saat berkendara sepeda motor berangkat kerja, tiba-tiba ada hewan melintas di depan dan reflek menarik rem lalu terjatuh. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => 'Briefing tiap awal shift dan sosialisasi terkait Safety riding',
                'preventive_action' => "Sosialisasi safety\nPengajuan training safety riding",
                'classification' => 'commuting_accident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '10/PD/V/2026',
                'victim_name' => 'ARIE RAHMAN ADIFRAN',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi PVC, Chainlink, KD & Razor',
                'bagian' => 'Produksi PVC, Chainlink, KD & Razor',
                'victim_position' => 'Operator Produksi PVC, Chainlink, KD & Razor',
                'incident_date' => '2026-05-25',
                'incident_time' => '02:10',
                'shift' => 'III',
                'category' => 'lti',
                'lost_hours' => null,
                'lost_days' => 2,
                'area_location' => 'Area Clip Razor',
                'chronology' => 'Pada jam 02.50 operator sedang mengerjakan Clip razor, pada saat bahan clip razor akan dibuka ikatan kawat yang mengikat razor, saat dilepas razor memutar dan nyangkut di ujung kawatnya, kemudian kawat digeser dan berputar kencang (release tension) yang membuat ujung razor mengenai bibir dan mengakibatkan luka sobek di area bibir. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => "Gemba area razor dan buat action plan:\n- Unsafe condition, area kerja penuh dengan FG dan NG\n- Re-layout area kerja\n- Training terhadap operator baru\n- Pemberian APD (Helm khusus dan apron)",
                'preventive_action' => 'Memonitoring setiap operator baru terkait training dan potensi bahaya di area kerja',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '11/PD/VI/2026',
                'victim_name' => 'GUNAWAN HERU',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi PVC, Chainlink, KD & Razor',
                'bagian' => 'Produksi PVC, Chainlink, KD & Razor',
                'victim_position' => 'Operator Produksi PVC, Chainlink, KD & Razor',
                'incident_date' => '2026-06-03',
                'incident_time' => '08:20',
                'shift' => 'I',
                'category' => 'lti',
                'lost_hours' => null,
                'lost_days' => 2,
                'area_location' => 'Area Produksi Razor',
                'chronology' => 'Pada saat merapihkan produk razor kategori NG yang bersangkutan mengangkat razor type 980R, ketika meletakkan barang tangan kanan tersangkut pada razor yang mengakibatkan luka sayatan pada lengan kanan. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => "Gemba area razor dan buat action plan:\n- Unsafe condition, area kerja penuh dengan FG dan NG\n- Re-layout area kerja\n- Training terhadap operator baru\n- Pemberian APD (Helm khusus dan apron)",
                'preventive_action' => "Memperketat monitoring setiap operator baru terkait training dan potensi bahaya di area kerja\nMelakukan gemba / patroli di area razor",
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing', // Alih Daya
            ],
            [
                'report_number' => '12/PD/VI/2026',
                'victim_name' => 'JHONY ABDUL ROZAK',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Teknik',
                'bagian' => 'Teknik',
                'victim_position' => 'Teknisi',
                'incident_date' => '2026-06-04',
                'incident_time' => '07:40',
                'shift' => 'III',
                'category' => 'lti',
                'lost_hours' => 0.6,
                'lost_days' => 2,
                'area_location' => 'Workshop Teknik',
                'chronology' => 'Pukul 06.40 Pak Jhony sedang mengerjakan pembuatan bobin NR2S dan melakukan aktivitas gerinda untuk menghaluskan bekas las-lasan pada bagian bobin yang terletak menyudut lalu gerinda tangan terlempar ke arah muka dan mengenai pipi sebelah kiri tepat di bawah kacamata (pada saat kejadian Pak Jhony sudah menggunakan kacamata). Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => "> Menghentikan sementara aktivitas penggerindaan pada area tersebut untuk investigasi penyebab kejadian.\n> Melakukan inspeksi kondisi gerinda tangan, batu gerinda, handle, dan guard pelindung untuk memastikan kelayakan alat",
                'preventive_action' => "> Mewajibkan penggunaan Face Shield dan Safety Glasses secara bersamaan saat aktivitas penggerindaan.\n> Membuat checklist inspeksi harian gerinda sebelum digunakan",
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '13/GD/VII/2026',
                'victim_name' => 'ACENG ROYANI',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Gudang',
                'bagian' => 'Gudang',
                'victim_position' => 'Staff Gudang',
                'incident_date' => '2026-07-25',
                'incident_time' => '17:16',
                'shift' => 'I',
                'category' => 'mtc',
                'lost_hours' => null,
                'lost_days' => null,
                'area_location' => 'Area Gedung D',
                'chronology' => 'Pukul 17.16 WIB terjadi kecelakaan kerja di area Gedung D, pada saat sedang muat barang WM Roll terjatuh dari atas mobil ke selokan dan mengalami luka-luka pada bagian kepala, dada, dan kaki. Penanganan pertama: Langsung dibawa ke Rumah Sakit.',
                'corrective_action' => "> Untuk muatan tidak melebihi dari kapasitas\n> Harus dihitung tonase dan kubikasinya",
                'preventive_action' => "Harus lebih mematuhi / teliti lagi dalam penerapan K3, SOP / APD kerja\n> Memastikan kapasitas armada sebelum dimuat",
                'classification' => 'workplace_incident',
                'employment_status' => 'kontrak',
            ],
            [
                'report_number' => '14/PD/VIII/2026',
                'victim_name' => 'IYAN R',
                'victim_gender' => 'laki_laki',
                'departemen' => 'Produksi WM',
                'bagian' => 'Produksi WM',
                'victim_position' => 'Operator Produksi WM',
                'incident_date' => '2026-08-31',
                'incident_time' => '12:00',
                'shift' => 'I',
                'category' => 'property_damage',
                'lost_hours' => null,
                'lost_days' => null,
                'area_location' => 'Area Mesin WS 6',
                'chronology' => 'Pada saat akan istirahat operator mematikan mesin WS 6 dan ditinggal pergi, tanpa disadari saat mesin jalan sebelum dimatikan timbul panas dan percikan api karena gesekan kawat dan dies. Percikan tersebut mengenai majun bekas untuk lap oli dan solar, dan pada saat kejadian ada karyawan yang lewat dan melihat mesin mengeluarkan asap lalu langsung minta bantuan karyawan lain untuk membantu memadamkan api menggunakan APAR. Penanganan pertama: Menggunakan APAR.',
                'corrective_action' => "Briefing spontan oleh atasan di tempat kejadian\nPembersihan area mesin",
                'preventive_action' => "Evaluasi pemakaian solar dan oli\nSafety talk selalu dilakukan\n5R rutin + Kain majun wajib dibuang setelah dipakai",
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
        ];

        $touchedRecordIds = [];

        DB::transaction(function () use ($rows, $resolveDept, $admin, &$touchedRecordIds) {
            foreach ($rows as $row) {
                $dept = $resolveDept($row['departemen']);

                // 1. Pastikan SafetyRecord (header tanggal) di departemen yang benar tersedia
                $record = SafetyRecord::firstOrCreate(
                    [
                        'department_id' => $dept->id,
                        'record_date' => $row['incident_date'],
                    ],
                    [
                        'overall_status' => SafetyRecord::STATUS_K3_ISSUE,
                        'incidents_count' => 0,
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ]
                );
                $touchedRecordIds[] = $record->id;

                // 2. Cek apakah laporan sudah pernah diseed (idempoten via report_number)
                $existingReport = AccidentReport::where('report_number', $row['report_number'])->first();
                $incidentId = $existingReport?->safety_incident_id;

                // 3. Buat / pindahkan / perbarui SafetyIncident terkait (tanpa memicu event notifikasi WA/Email)
                $incident = SafetyIncident::withoutEvents(function () use ($incidentId, $record, $row, $admin, &$touchedRecordIds) {
                    $payload = [
                        'safety_record_id' => $record->id,
                        'incident_time' => $row['incident_time'].':00',
                        'category' => SafetyRecord::STATUS_K3_ISSUE,
                        'k3_category' => $row['category'],
                        'location' => $row['area_location'],
                        'notes' => "[{$row['report_number']}] {$row['victim_name']} ({$row['bagian']}) — {$row['chronology']}",
                        'photo_path' => '',
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ];

                    if ($incidentId && ($found = SafetyIncident::find($incidentId))) {
                        // Jika sebelumnya berada di departemen lama, catat agar record lama dihitung ulang ke OK
                        if ((int) $found->safety_record_id !== (int) $record->id) {
                            $touchedRecordIds[] = (int) $found->safety_record_id;
                        }
                        $found->update($payload);

                        return $found;
                    }

                    return SafetyIncident::create($payload);
                });

                // 4. Tentukan lost_time_value & unit (prioritas hari jika > 0, else jam jika > 0)
                $lostValue = null;
                $lostUnit = null;
                if (! empty($row['lost_days']) && $row['lost_days'] > 0) {
                    $lostValue = $row['lost_days'];
                    $lostUnit = 'hari';
                } elseif (! empty($row['lost_hours']) && $row['lost_hours'] > 0) {
                    $lostValue = $row['lost_hours'];
                    $lostUnit = 'jam';
                }

                // 5. Simpan / perbarui AccidentReport (BM-F-WM-12 R02)
                AccidentReport::updateOrCreate(
                    ['report_number' => $row['report_number']],
                    [
                        'safety_incident_id' => $incident->id,
                        'accident_classification' => $row['classification'],
                        'accident_category' => $row['category'],
                        'victim_name' => $row['victim_name'],
                        'victim_gender' => $row['victim_gender'],
                        'department_id' => $dept->id,
                        'victim_position' => $row['victim_position'],
                        'employment_status' => $row['employment_status'],
                        'area_location' => $row['area_location'],
                        'incident_date' => $row['incident_date'],
                        'incident_time' => $row['incident_time'].':00',
                        'shift' => $row['shift'],
                        'using_ppe' => true,
                        'lost_time_value' => $lostValue,
                        'lost_time_unit' => $lostUnit,
                        'chronology_and_root_cause' => $row['chronology'],
                        'corrective_action' => $row['corrective_action'],
                        'preventive_action' => $row['preventive_action'],
                        'report_city' => 'Cikarang',
                        'report_date' => $row['incident_date'],
                        'reporter_name' => $admin->name,
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ]
                );
            }

            // 6. Hitung ulang overall_status & incidents_count pada seluruh tanggal kejadian (termasuk departemen lama yang dipindah)
            foreach (array_unique($touchedRecordIds) as $recId) {
                SafetyRecord::find($recId)?->recalculateOverallStatus($admin->id);
            }
        });

        // 7. Isi otomatis OK (Hijau) untuk seluruh tanggal 2026-01-01 s.d. hari ini pada semua departemen AKTIF
        $startDate = Carbon::createFromDate(2026, 1, 1);
        $endDate = Carbon::today()->year === 2026
            ? Carbon::today()
            : Carbon::createFromDate(2026, 12, 31);

        $allActiveDeptIds = Department::active()->pluck('id')->all();
        $nowTs = now();
        $batch = [];

        foreach (CarbonPeriod::create($startDate, $endDate) as $date) {
            $dateStr = $date->format('Y-m-d');
            foreach ($allActiveDeptIds as $deptId) {
                $batch[] = [
                    'department_id' => $deptId,
                    'record_date' => $dateStr,
                    'overall_status' => SafetyRecord::STATUS_OK,
                    'incidents_count' => 0,
                    'notes' => null,
                    'created_by' => $admin->id,
                    'updated_by' => $admin->id,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ];

                if (count($batch) >= 500) {
                    DB::table('safety_records')->insertOrIgnore($batch);
                    $batch = [];
                }
            }
        }

        if (! empty($batch)) {
            DB::table('safety_records')->insertOrIgnore($batch);
        }

        $this->command?->info('Revisi seeding 14 kejadian kecelakaan 2026 sesuai kolom Departemen & auto-OK (Hijau) selesai!');
    }
}
