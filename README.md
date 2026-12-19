# Safety & Environmental Cross Calendar (K3 & Lingkungan) — PT. Bevananda Mustika

Aplikasi web full-stack berbasis **Laravel 11** (Blade + Tailwind CSS + Alpine.js) dan **MySQL** untuk pencatatan, pemantauan KPI, pelaporan temuan foto bukti, notifikasi otomatis multi-channel (In-App, Email, WhatsApp), ekspor laporan, serta audit trail K3 & Lingkungan (ISO 45001 / ISO 14001) di **PT. Bevananda Mustika**.

---

## Fitur Utama

1. **Autentikasi & Hak Akses (RBAC 3 Role)**
   - **Admin / MR (`admin`)**: Akses penuh ke Master Departemen, Master Pengguna (termasuk reset password, pengaturan nomor WA, toggle penerima notifikasi, aktif/nonaktif akun), Master Kategori Status, Pengaturan Notifikasi, Audit Trail ISO/K3, seluruh kalender departemen, serta ekspor laporan.
   - **PIC Departemen / Supervisor (`pic`)**: Mengisi, memperbarui, mereset, dan melampirkan foto bukti pada departemen yang di-assign ke akunnya; akses *read-only* untuk departemen lain.
   - **Viewer / Manajemen (`viewer`)**: Akses *read-only* untuk kalender semua departemen, statistik KPI real-time, foto bukti temuan (lightbox), rekap log temuan, dan ekspor CSV/Excel.

2. **Master Data & Seeder Resmi (13 Departemen)**
   - `MR` — Management Representative
   - `DK` — Dokumen Kontrol
   - `PD` — Produksi
   - `PB` — Pembelian
   - `PJ` — Penjualan
   - `QC` — Quality Control
   - `TK` — Teknik
   - `HR` — Human Resource / HRD
   - `PC` — PPIC
   - `GD` — Gudang
   - `TS` — Technical Support
   - `AI` — Audit Internal
   - `FA` — Finance & Accounting

3. **Kalender K3 Interaktif (Mobile-First)**
   - Bulatan tanggal besar (`Min` s/d `Sab`) dengan pewarnaan otomatis (**Hijau = OK**, **Oranye = Isu Lingkungan**, **Merah = Isu K3**, **Abu-abu = Belum Diisi**).
   - Ikon kamera kecil pada bulatan tanggal yang memiliki lampiran foto bukti.
   - 4 Kartu KPI Bulanan Real-time lengkap dengan persentase & progress bar kepatuhan.
   - **Mode Klik Cepat (Cycle)** untuk mengisi cepat Hijau (OK) / Reset dengan perlindungan agar temuan Oranye/Merah tidak terhapus tidak sengaja.
   - Modal input/edit dengan **2 tombol unggah foto** (*Ambil Foto Kamera* `capture="environment"` untuk HP/tablet & *Pilih dari Galeri/File* untuk PC/laptop).
   - **Validasi Wajib Foto** di frontend (tombol Simpan terkunci) maupun backend (`SafetyRecordRequest` dengan `required_if:status,env_issue,k3_issue`).
   - **Kompresi Foto Client-Side** menggunakan HTML5 Canvas (maks. 1200px, JPEG quality 0.8) + pratinjau langsung + **Lightbox** perbesar foto.

4. **Sistem Notifikasi Otomatis (Queue)**
   - Terpicu otomatis saat status disimpan/diubah ke **Oranye (`env_issue`)** atau **Merah (`k3_issue`)**.
   - Penerima: Seluruh user aktif dengan `receive_notifications = true` + PIC departemen terkait.
   - **In-App (Database Notification)**: Badge lonceng navbar + tautan langsung ke tanggal kejadian + *Tandai sudah dibaca*.
   - **Email (`MailMessage`)**: Detail kejadian, tautan kalender, pratinjau & lampiran foto bukti.
   - **WhatsApp Gateway (`WhatsAppNotificationService`)**: Configurable via `.env` (`WA_API_DRIVER`, `WA_API_URL`, `WA_API_TOKEN`) mendukung **Fonnte**, **Wablas**, maupun **Generic HTTP POST API**.
   - Halaman **Pengaturan Notifikasi** di menu Admin untuk mengaktifkan/menonaktifkan channel dan uji kirim WA.

5. **Rekap Log Temuan, Ekspor & Audit Trail**
   - Halaman **Rekap Log Temuan** (khusus Oranye & Merah) dengan thumbnail foto, Lightbox, dan filter periode/departemen.
   - **Ekspor CSV (UTF-8 BOM)** dan **Ekspor Excel (`.xls`)** sesuai filter aktif.
   - **Audit Trail ISO/K3**: Mencatat `created_by`, `updated_by`, `created_at`, `updated_at`, serta log historis pada tabel `safety_record_logs`.

---

## Prasyarat Sistem

- **PHP** >= 8.2 (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `json`)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM**
- **MySQL** >= 8.0 / MariaDB >= 10.6

---

## Petunjuk Instalasi

### 1. Instalasi Dependensi Backend & Frontend
```bash
composer install
npm install
npm run build
```

### 2. Konfigurasi Environment (`.env`)
Salin `.env.example` ke `.env` (jika belum ada), lalu sesuaikan kredensial MySQL, SMTP Email, dan WhatsApp Gateway:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=monitoring_k3
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=database

# Konfigurasi Email (SMTP)
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=k3-alert@bevananda.co.id
MAIL_PASSWORD=secret
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="k3-alert@bevananda.co.id"
MAIL_FROM_NAME="K3 & Lingkungan PT. Bevananda Mustika"

# Konfigurasi WhatsApp Gateway (fonnte | wablas | generic)
WA_API_DRIVER=fonnte
WA_API_URL=https://api.fonnte.com/send
WA_API_TOKEN=your_whatsapp_api_token_here
```

### 3. Generate Key, Migrasi Database, Seeder & Storage Link
Pastikan database `monitoring_k3` sudah dibuat di MySQL, lalu jalankan:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

### 4. Jalankan Server & Queue Worker
Pada terminal pertama (web server):
```bash
php artisan serve
```

Pada terminal kedua (wajib dijalankan agar notifikasi Email & WhatsApp via Queue terkirim):
```bash
php artisan queue:work --tries=3
```
*(Untuk lingkungan development sederhana tanpa worker terpisah, Anda dapat mengubah `QUEUE_CONNECTION=sync` di file `.env`.)*

---

## Akun Default (Hasil `UserSeeder`)

| Role | Email | Password | Departemen | Notifikasi Global |
|---|---|---|---|---|
| **Admin / MR** | `admin@bevananda.co.id` | `password123` | `MR` | Aktif |
| **PIC Departemen** | `pic.pd@bevananda.co.id` | `password123` | `PD` (Produksi) | Aktif |
| **Viewer / Manajemen** | `viewer@bevananda.co.id` | `password123` | `MR` | Nonaktif |

> **Catatan Keamanan:** Segera ubah password default melalui menu **Profil → Ubah Password** atau **Master Pengguna → Reset PW** sebelum digunakan pada lingkungan produksi.
