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

class Accident2023To2026Seeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first() ?? User::first();
        if (! $admin) {
            $this->command?->error('Tidak ditemukan user di database.');

            return;
        }

        $deptsByCode = Department::all()->keyBy('code');
        $resolveDept = function (string $code) use ($deptsByCode): Department {
            return $deptsByCode->get($code)
                ?? $deptsByCode->get('PD1')
                ?? $deptsByCode->get('PD')
                ?? $deptsByCode->first();
        };

        // 29 Kejadian Historis 2023–2025 dari Sheet "data PBI"
        $rows = [
            // ======================== 2023 (8 Kejadian) ========================
            [
                'report_number' => '01/PD/VIII/2023',
                'victim_name' => 'Yulianto Agus W',
                'dept_code' => 'PD1',
                'position' => 'Produksi WM',
                'date' => '2023-08-10',
                'time' => '10:15',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area WM-02',
                'chronology' => 'Pada saat Operator (Korban) sedang berjalan di area WM-02, ada bagian ujung Raw Material (Kawat) yang keluar dari bundle ikatan mengarah ke Safety Route dan menusuk kaki kanan di atas mata kaki. Korban menggunakan APD Lengkap meliputi sepatu safety, seragam kerja, helm serta sarung tangan. Penanganan pertama: Membersihkan luka menggunakan obat antiseptik serta membalut luka dengan perban.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '02/PD/VIII/2023',
                'victim_name' => 'Pendi',
                'dept_code' => 'PD3',
                'position' => 'Helper',
                'date' => '2023-08-25',
                'time' => '19:30',
                'shift' => 'II',
                'category' => 'mtc',
                'lost_days' => 1,
                'location' => 'Area Packing Eco Razor',
                'chronology' => 'Pada saat melakukan aktivitas packing ulang Eco Razor 730 MM, tumpukan gulungan razor mengenai punggung tangan. Korban tidak menggunakan sarung tangan kulit pelindung benda tajam. Penanganan pertama: Membersihkan luka menggunakan obat antiseptik serta membalut luka dengan perban.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '01/PD/IX/2023',
                'victim_name' => 'Basuki',
                'dept_code' => 'GD',
                'position' => 'Driver Forklift',
                'date' => '2023-09-01',
                'time' => '21:20',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Operasional Forklift',
                'chronology' => 'Pada saat sedang menggunakan Forklift mendadak tuas transmisi tidak berfungsi. Forklift diberhentikan dan dimatikan setelah itu tiba-tiba terdengar suara ledakan dan keluar asap dari dalam kap mesin, beberapa saat kemudian keluar api dan terbakar (dimatikan menggunakan APAR). Penanganan pertama: Mematikan mesin dan memadamkan api dengan menggunakan APAR.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '02/PD/IX/2023',
                'victim_name' => 'M David Setiawan',
                'dept_code' => 'OPR',
                'position' => 'Technical Support',
                'date' => '2023-09-06',
                'time' => '11:00',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 3,
                'location' => 'Belakang Gedung A',
                'chronology' => 'Pada saat proses pemindahan Waste Wiremesh di belakang Gedung A, wiremesh yang dibawa merosot dan jatuh ke depan menimpa kaki. Penanganan pertama: Membuka sepatu safety, memeriksa kondisi kaki, dan pemeriksaan medis lebih lanjut di Klinik Budi Asih.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '03/PD/IX/2023',
                'victim_name' => 'Samuri',
                'dept_code' => 'GD',
                'position' => 'Driver Forklift',
                'date' => '2023-09-12',
                'time' => '22:00',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => null,
                'location' => 'Area Pemindahan Barang',
                'chronology' => 'Pada saat sedang memindahkan barang, selang hidrolik forklift bocor dan terjadi ceceran B3 cair/oli forklift. Tindak lanjut: Maintenance harus dilakukan lebih berkala, pemeriksaan ditingkatkan frekuensinya dengan checklist pemeriksaan.',
                'corrective_action' => 'Maintenance berkala dan checklist pemeriksaan forklift',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '01/PD/X/2023',
                'victim_name' => 'Yanto',
                'dept_code' => 'QC',
                'position' => 'Inspector Incoming',
                'date' => '2023-10-06',
                'time' => '22:30',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Incoming QC',
                'chronology' => 'Pada saat membuka plastik bungkus coilan bahan baku, plate esser yang berada di dalam bungkus plastik tersebut sudah dalam kondisi putus/lepas, sehingga saat melakukan perobekan plastik dengan cutter, telapak tangan tanpa sengaja tersangkut plate esser tersebut. Penanganan pertama: Membersihkan luka, antiseptik, perban, dan dilarikan ke RS Permata Keluarga.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '02/PD/X/2023',
                'victim_name' => 'Dadan Hamdani',
                'dept_code' => 'OPR',
                'position' => 'Office Boy',
                'date' => '2023-10-26',
                'time' => '15:30',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Kawasan Hyundai',
                'chronology' => 'Saat mengendarai motor di Kawasan Hyundai, ketika belok kanan dan hendak menyebrang ada mobil yang berhenti mendadak sehingga rem mendadak mengakibatkan motor tergelincir jatuh. Penanganan pertama: Obat antiseptik pada luka di tangan dan diperiksakan ke klinik.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '01/PD/XI/2023',
                'victim_name' => 'Tata Suwanta',
                'dept_code' => 'GD',
                'position' => 'Driver Forklift',
                'date' => '2023-11-01',
                'time' => '16:30',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Muat Barang',
                'chronology' => 'Pada saat memuat barang jadi ke mobil dengan menggunakan crane, Pak Tata yang memegang bahan baku sambil berjalan tidak sengaja menginjak balok kayu yang terdapat paku dan menembus ke dalam sepatu safety. Penanganan pertama: Membersihkan luka dengan antiseptik dan dirujuk ke RS.',
                'corrective_action' => null,
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],

            // ======================== 2024 (12 Kejadian) ========================
            [
                'report_number' => '01/PD/I/2024',
                'victim_name' => 'Yapi Setiawan',
                'dept_code' => 'PD1',
                'position' => 'Production',
                'date' => '2024-01-19',
                'time' => '06:30',
                'shift' => 'III',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Produksi',
                'chronology' => 'Ketika menutup pintu mesin, posisi tangan kanan memegang area yang berpotensi bahaya sehingga terjepit oleh pintu mesin tersebut. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Stoper pintu dipindahkan',
                'classification' => 'workplace_incident',
                'employment_status' => 'kontrak',
            ],
            [
                'report_number' => '01/GD/II/2024',
                'victim_name' => 'Operator Forklift',
                'dept_code' => 'GD',
                'position' => 'Warehouse',
                'date' => '2024-02-05',
                'time' => '11:30',
                'shift' => 'I',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Area Warehouse',
                'chronology' => 'Setelah Forklift mengambil barang finishgood, lajur forklift sempit dan di depan terhalang WM Roll yang sudah dipalet. Pada saat dilewati dan garpu forklift dinaikkan terjadi senggolan pada pipa angin sehingga terjadi kebocoran pada pipa angin tersebut. Penanganan pertama: Perbaikan pipa dengan mengelas ulang (membuat PPM untuk tim Teknik).',
                'corrective_action' => 'Refresh Safety Induction untuk meningkatkan awareness Operator',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '01/PD/II/2024',
                'victim_name' => 'Yulianto Agus Wibowo',
                'dept_code' => 'PD1',
                'position' => 'Production',
                'date' => '2024-02-12',
                'time' => '13:45',
                'shift' => 'I',
                'category' => 'mtc',
                'lost_days' => 1,
                'location' => 'Area Mesin WM',
                'chronology' => 'Pada saat menutup pintu mesin WM, secara tidak sengaja tangan memegang posisi stoper dan saat pintu tertutup jari kelingking terjepit. Penanganan pertama: Korban dirujuk ke RS Amanda Cikarang.',
                'corrective_action' => 'Stoper pintu dipindahkan',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '02/PD/II/2024',
                'victim_name' => 'Adi Rohadi',
                'dept_code' => 'PD3',
                'position' => 'Production',
                'date' => '2024-02-22',
                'time' => '09:45',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Mesin Razor',
                'chronology' => 'Pada saat mengangkat material yang akan dikerjakan di mesin razor, tidak sengaja tangan bersenggolan dengan material yang lainnya sehingga mengakibatkan sayatan pada tangan kanan. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '01/PD/III/2024',
                'victim_name' => 'Sholekan',
                'dept_code' => 'PD1',
                'position' => 'Production',
                'date' => '2024-03-01',
                'time' => '09:20',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Mesin Shearing',
                'chronology' => 'Pada saat memotong roll terakhir di mesin shearing, saudara Sholekan mengambil pipa roll untuk mencungkil bagian yang posisinya tidak pas/kurang presisi, namun tidak sengaja pipa roll yang dipakai terlepas dan mengenai kening sehingga menimbulkan luka. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '01/PD/IV/2024',
                'victim_name' => 'Ribut',
                'dept_code' => 'PD1',
                'position' => 'Production',
                'date' => '2024-04-17',
                'time' => '20:30',
                'shift' => 'III',
                'category' => 'mtc',
                'lost_days' => 2,
                'location' => 'Area Produksi',
                'chronology' => 'Ketika mengangkat material (posisi mundur), sepatu tersandung pada material lain sehingga sepatu terlepas dan kaki menginjak potongan seng yang mengakibatkan luka pada kaki. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '01/PD/VI/2024',
                'victim_name' => 'Abdul Azis',
                'dept_code' => 'PD2',
                'position' => 'Production',
                'date' => '2024-06-08',
                'time' => '13:50',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 1,
                'location' => 'Area Frame / Bronjong',
                'chronology' => 'Pada saat mengoperasikan alat bantu untuk ngeframe tidak sengaja alat bantu/perkakas tersebut terpental dan mengakibatkan Twist Main Hexagonal menancap dan melukai tangan sebelah kanan. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Memperbaiki Alat Frame dan Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '02/PD/VI/2024',
                'victim_name' => 'Akhmad Irfai',
                'dept_code' => 'PD3',
                'position' => 'Production',
                'date' => '2024-06-12',
                'time' => '20:24',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Packing Razor',
                'chronology' => 'Pada saat memindahkan razor yang sudah dipacking tidak sengaja razor tembus dari packingan dan mengenai lutut sehingga menimbulkan luka robek pada lutut sebelah kanan. Penanganan pertama: Korban dirujuk ke RS Permata Keluarga.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '02/GD/VIII/2024',
                'victim_name' => 'Suhendra',
                'dept_code' => 'GD',
                'position' => 'Gudang',
                'date' => '2024-08-01',
                'time' => '17:20',
                'shift' => 'II',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Gudang Bronjong',
                'chronology' => 'Pada saat ambil Bronjong tiba-tiba Bronjong sebelahnya roboh karena terlalu cepat balik haluan tidak cukup dan jatuh menimpa forklift. Penanganan pertama: Perbaikan terhadap susunan barang dan perbaikan layout.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '02/GD/X/2024',
                'victim_name' => 'Suhendra',
                'dept_code' => 'GD',
                'position' => 'Gudang',
                'date' => '2024-10-10',
                'time' => '14:24',
                'shift' => 'I',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Area Unloading Gudang',
                'chronology' => 'Proses Unloading bahan baku sheet galv ada 7 coil, jalan yang terakhir berat 2201 kg. Garpu kurang maju di coilnya sehingga coil tersebut miring dan jatuh mengenai tembok/dinding sampai ambruk. Penanganan pertama: Diberikan training oleh tim berpengalaman.',
                'corrective_action' => 'Refresh Safety Induction dan memastikan Operator memakai APD dengan benar serta Briefing K3 tiap pagi',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '02/GD/X/2024-B',
                'victim_name' => 'Cecep',
                'dept_code' => 'GD',
                'position' => 'Gudang',
                'date' => '2024-10-23',
                'time' => '22:45',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 2,
                'location' => 'Area Loading Truk Fuso',
                'chronology' => 'Akan melakukan pengecekan barang di Truk, Operator naik ke pinggir truk Fuso, tanpa diduga bak pintu terbuka padahal sebelumnya sudah dilakukan pengecekan dan kondisi pintu kuat. Penanganan pertama: Korban dirujuk ke RS.',
                'corrective_action' => 'Memastikan kembali handle pintu truck tidak ada rusak dan dalam kondisi aman serta dilakukan sosialisasi Training + Safety Induction',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '12/PS/XII/2024',
                'victim_name' => 'A. SULISTYO DWI ADIWIBOWO',
                'dept_code' => 'OPR',
                'position' => 'Project Service',
                'date' => '2024-12-02',
                'time' => '11:00',
                'shift' => 'I',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Arah Jababeka (Visit Project)',
                'chronology' => 'Senin 2/12/2024 berangkat ke vendor/visit project, saat berbelok ke arah Jababeka menabrak belakang mobil lain. Penanganan pertama: Kondisi sopir baik-baik saja, mobil dibawa ke bengkel.',
                'corrective_action' => 'Memastikan kondisi badan sedang FIT dan konsentrasi saat berkendara',
                'classification' => 'workplace_incident',
                'employment_status' => 'kontrak',
            ],

            // ======================== 2025 (9 Kejadian) ========================
            [
                'report_number' => '01/TK/I/2025',
                'victim_name' => 'Agus Susanto',
                'dept_code' => 'TK',
                'position' => 'Teknik',
                'date' => '2025-01-06',
                'time' => '14:28',
                'shift' => 'I',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Depan Area MC TRT5/01',
                'chronology' => 'Ada permintaan pengelasan/perbaikan penutup jalur kabel di depan area MC TRT5/01 posisi melengkung. Setelah dicek tidak ada kabel, kemudian melanjutkan las namun 30 menit kemudian ada api dari sampah yang terkena percikan las. Penanganan pertama: Mengambil APAR untuk memadamkan api.',
                'corrective_action' => 'Dalam setiap aktivitas pengelasan wajib mengecek lingkungan, kebersihan, sampah yang bisa memicu terjadinya kebakaran (Sosialisasi dan Refresh aktivitas sebelum pengelasan)',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '02/QC/III/2025',
                'victim_name' => 'M. ZUHDI',
                'dept_code' => 'QC',
                'position' => 'QC',
                'date' => '2025-03-13',
                'time' => '07:12',
                'shift' => 'I',
                'category' => 'fac',
                'lost_days' => 1,
                'location' => 'Area QC',
                'chronology' => 'Saat menggores permukaan PC dengan cutter dan penggaris, pegangan tangan pada penggaris bergeser karena permukaan licin sehingga jempol tangan ikut bergeser dan terkena cutter dan tidak menggunakan APD (Sarung Tangan) yang benar. Penanganan pertama: First Aid, membersihkan luka dan diberi Betadine serta perban.',
                'corrective_action' => 'Memastikan menggunakan APD yang benar, memastikan menggunakan alat uji yang sesuai standar',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '03/TK/V/2025',
                'victim_name' => 'M. Agustian',
                'dept_code' => 'TK',
                'position' => 'Teknik',
                'date' => '2025-05-05',
                'time' => '10:30',
                'shift' => 'I',
                'category' => 'nearmiss',
                'lost_days' => 1,
                'location' => 'Atas Office Warehouse Gedung D',
                'chronology' => 'Bagian wire guide pada crane hoist hampir terlepas karena plat mounting wire guide patah. Ketika melakukan perbaikan crane hoist digeser menuju atas ruang office Gedung D, bagian wire guide terlepas dan jatuh ke ruang kantor Gedung D dan merusak plafon. Penanganan pertama: Memastikan tidak ada korban.',
                'corrective_action' => 'Membuat kotak pengaman pada crane hoist khususnya bagian wire guide agar jika wire guide lepas tidak jatuh ke bawah',
                'classification' => 'workplace_incident',
                'employment_status' => 'kontrak',
            ],
            [
                'report_number' => '04/PS/VI/2025',
                'victim_name' => 'Sugiyarto',
                'dept_code' => 'OPR',
                'position' => 'Production Support',
                'date' => '2025-06-20',
                'time' => '14:00',
                'shift' => 'I',
                'category' => 'fac',
                'lost_days' => 1,
                'location' => 'Area Setting Mesin',
                'chronology' => 'Pada saat setting mesin dan melihat FG yang sedang berjalan, tangan kanan tanpa sengaja menyentuh FG yang baru keluar dari mesin (panas) sehingga menyebabkan luka bakar. Penanganan pertama: Dialiri dengan air mengalir dan dikompres dengan tisu basah.',
                'corrective_action' => 'Fokus saat setting mesin terhadap bahan baku panas',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '05/PD/VI/2025',
                'victim_name' => 'M. Irwan',
                'dept_code' => 'PD1',
                'position' => 'Produksi',
                'date' => '2025-06-27',
                'time' => '00:10',
                'shift' => 'III',
                'category' => 'lti',
                'lost_days' => 1,
                'location' => 'Line Bahan Baku Produksi',
                'chronology' => 'Ketika sedang mengoperasikan mesin, operator menemukan hasil produksi berlubang dan melakukan pengecekan ke line bahan baku. Saat membungkuk untuk mengurai kawat yang kusut di area bobin, ujung kawat yang menjuntai mengenai mata kiri operator menyebabkan luka robek dan berdarah. Penanganan pertama: Dibawa ke Rumah Sakit.',
                'corrective_action' => 'Memberikan sign APD yang wajib digunakan di tiap mesin (termasuk kacamata safety) serta menekuk ujung kawat penahan kusut',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '06/PD/VIII/2025',
                'victim_name' => 'Ahmad Patawi',
                'dept_code' => 'PD1',
                'position' => 'Produksi',
                'date' => '2025-08-26',
                'time' => '11:30',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 6,
                'location' => 'Mesin WM 08',
                'chronology' => 'Ketika proses produksi sedang berlangsung di WM 08, mesin dalam kondisi STOP dengan ALARM Error Cross Wire. Tidak mengetahui mesin dalam kondisi Auto, korban mendekat tanpa membuka pintu MVL dan memasukkan tangan ke area welding press untuk menggeser CW sehingga welding press turun menjepit ibu jari. Penanganan pertama: Dibawa ke Rumah Sakit.',
                'corrective_action' => "Penambahan fitur pengaman pada celah mesin MVL\nPenambahan tombol STOP di area tengah mesin",
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '08/GD/XII/2025',
                'victim_name' => 'Walid',
                'dept_code' => 'GD',
                'position' => 'Gudang',
                'date' => '2025-11-27',
                'time' => '11:31',
                'shift' => 'I',
                'category' => 'lti',
                'lost_days' => 6,
                'location' => 'Area Hoist Gudang',
                'chronology' => 'Pada saat mengangkat frame dengan Hoist, frame terlepas dikarenakan kawat pengikat di satu sisi hanya satu, mengakibatkan frame lepas dan menimpa operator. Penanganan pertama: Dibawa ke Rumah Sakit.',
                'corrective_action' => 'Refresh training dan memastikan setiap pengangkatan barang, tali pengikat harus sesuai',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
            [
                'report_number' => '07/TK/XII/2025',
                'victim_name' => 'Yayan Kusyandi',
                'dept_code' => 'TK',
                'position' => 'Teknik',
                'date' => '2025-12-03',
                'time' => '03:20',
                'shift' => 'III',
                'category' => 'mtc',
                'lost_days' => 1,
                'location' => 'Pintu Gerbang Gedung C (Dekat Pos Security)',
                'chronology' => 'Rabu 3 Des 2025 jam 03.20 WIB Yayan menangani perbaikan tombol start mesin TRT5.03. Ketika akan membuka pintu gerbang Gedung C (dekat pos security), tangan terjepit kuncian gembok pintu saat mendorong pintu sehingga jari manis sebelah kanan terluka dan harus dibawa ke rumah sakit. Penanganan pertama: Dibawa ke Rumah Sakit.',
                'corrective_action' => 'Menghilangkan bagian pengunci yang dapat menimbulkan kecelakaan kerja',
                'classification' => 'workplace_incident',
                'employment_status' => 'tetap',
            ],
            [
                'report_number' => '09/GD/XII/2025',
                'victim_name' => 'Nandika Azhar',
                'dept_code' => 'GD',
                'position' => 'Gudang',
                'date' => '2025-12-15',
                'time' => '06:00',
                'shift' => 'II',
                'category' => 'lti',
                'lost_days' => 6,
                'location' => 'Area Muat Barang Gudang',
                'chronology' => 'Pada saat muat barang di atas mobil, kakinya terpeleset ketika menginjak tiang lepas, sehingga tangannya masuk di antara razor dan menggores tangan mengakibatkan luka sobek serta harus dijahit. Penanganan pertama: Dibawa ke Rumah Sakit.',
                'corrective_action' => 'Memberikan rambu-rambu K3 terkait benda-benda berbahaya',
                'classification' => 'workplace_incident',
                'employment_status' => 'outsourcing',
            ],
        ];

        $touchedRecordIds = [];

        DB::transaction(function () use ($rows, $resolveDept, $admin, &$touchedRecordIds) {
            foreach ($rows as $row) {
                $dept = $resolveDept($row['dept_code']);

                $record = SafetyRecord::firstOrCreate(
                    [
                        'department_id' => $dept->id,
                        'record_date' => $row['date'],
                    ],
                    [
                        'overall_status' => SafetyRecord::STATUS_K3_ISSUE,
                        'incidents_count' => 0,
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ]
                );
                $touchedRecordIds[] = $record->id;

                $existingReport = AccidentReport::where('report_number', $row['report_number'])->first();
                $incidentId = $existingReport?->safety_incident_id;

                $incident = SafetyIncident::withoutEvents(function () use ($incidentId, $record, $row, $admin, &$touchedRecordIds) {
                    $payload = [
                        'safety_record_id' => $record->id,
                        'incident_time' => $row['time'].':00',
                        'category' => SafetyRecord::STATUS_K3_ISSUE,
                        'k3_category' => $row['category'],
                        'location' => $row['location'],
                        'notes' => "[{$row['report_number']}] {$row['victim_name']} ({$row['position']}) — {$row['chronology']}",
                        'photo_path' => '',
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ];

                    if ($incidentId && ($found = SafetyIncident::find($incidentId))) {
                        if ((int) $found->safety_record_id !== (int) $record->id) {
                            $touchedRecordIds[] = (int) $found->safety_record_id;
                        }
                        $found->update($payload);

                        return $found;
                    }

                    return SafetyIncident::create($payload);
                });

                AccidentReport::updateOrCreate(
                    ['report_number' => $row['report_number']],
                    [
                        'safety_incident_id' => $incident->id,
                        'accident_classification' => $row['classification'],
                        'accident_category' => $row['category'],
                        'victim_name' => $row['victim_name'],
                        'victim_gender' => 'laki_laki',
                        'department_id' => $dept->id,
                        'victim_position' => $row['position'],
                        'employment_status' => $row['employment_status'],
                        'area_location' => $row['location'],
                        'incident_date' => $row['date'],
                        'incident_time' => $row['time'].':00',
                        'shift' => $row['shift'],
                        'using_ppe' => true,
                        'lost_time_value' => $row['lost_days'],
                        'lost_time_unit' => $row['lost_days'] !== null ? 'hari' : null,
                        'chronology_and_root_cause' => $row['chronology'],
                        'corrective_action' => $row['corrective_action'],
                        'preventive_action' => null,
                        'report_city' => 'Cikarang',
                        'report_date' => $row['date'],
                        'reporter_name' => $admin->name,
                        'created_by' => $admin->id,
                        'updated_by' => $admin->id,
                    ]
                );
            }

            foreach (array_unique($touchedRecordIds) as $recId) {
                SafetyRecord::find($recId)?->recalculateOverallStatus($admin->id);
            }
        });

        // Isi otomatis OK (Hijau) untuk seluruh tanggal 2023-01-01 s.d. 2025-12-31 pada semua departemen Kalender
        $calendarDeptIds = Department::forCalendar()->pluck('id')->all();
        if (! empty($calendarDeptIds)) {
            $nowTs = now();
            $batch = [];
            foreach (CarbonPeriod::create(Carbon::createFromDate(2023, 1, 1), Carbon::createFromDate(2025, 12, 31)) as $date) {
                $dateStr = $date->format('Y-m-d');
                foreach ($calendarDeptIds as $deptId) {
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
        }

        // Pastikan 14 kejadian 2026 juga tersinkron
        $this->call(Accident2026ExcelSeeder::class);

        $this->command?->info('Seeding lengkap 43 kejadian kecelakaan kerja (2023–2026) ke Monitoring K3 & Laporan Kecelakaan Kerja selesai!');
    }
}
