# E-Channel · Monitoring EDC dan Mini ATM

Aplikasi web berbasis **Laravel** untuk memantau populasi terminal **EDC** dan **Mini ATM**, aktivitas transaksi harian, performa per cabang dan per mesin, laporan siap ekspor/cetak, serta impor data secara terkendali dengan hak akses berbasis role.

> **Catatan penggunaan:** Versi ini ditujukan untuk lingkungan **lokal dan demo menggunakan data sintetis**. Jangan mengunggah data bank asli, berkas ekspor nyata, `.env`, kata sandi, atau dump database ke repositori Git.

---

## Daftar Isi

- [Fitur dan Fungsi Utama](#fitur-dan-fungsi-utama)
- [Role dan Hak Akses](#role-dan-hak-akses)
- [Teknologi yang Digunakan](#teknologi-yang-digunakan)
- [Prasyarat Sistem](#prasyarat-sistem)
- [Cara Menjalankan Aplikasi](#cara-menjalankan-aplikasi)
- [Data Demo Bawaan](#data-demo-bawaan)
- [Catatan Aturan Data](#catatan-aturan-data)
- [Pemecahan Masalah](#pemecahan-masalah)
- [Struktur Proyek dan Dokumentasi](#struktur-proyek-dan-dokumentasi)
- [Tim Pengembang](#tim-pengembang)
- [Rujukan Teknis](#rujukan-teknis)

---

## Fitur dan Fungsi Utama

| Modul | URL | Fungsi Utama |
| --- | --- | --- |
| **Dashboard** | `/dashboard` | Menampilkan enam kartu ringkasan (total mesin, mesin bertransaksi, mesin tanpa transaksi, total merchant, baris transaksi, dan total nominal), grafik nominal harian, distribusi kanal (`ON US`, `OFF US`, `MINI ATM`), catatan kualitas data, serta 5 transaksi terbaru. Setiap kartu membuka halaman terkait jika akun memiliki akses. |
| **Monitoring Transaksi** | `/transaksi` | Daftar detail transaksi yang dapat difilter berdasarkan rentang tanggal, cabang, kanal, dan kata kunci (kode terminal atau nama merchant). Total nominal dihitung dari seluruh hasil filter. |
| **Status EDC** | `/status-edc` | Memantau aktivitas setiap terminal EDC dan Mini ATM dalam populasi periode terpilih untuk membedakan mesin yang bertransaksi dan yang tanpa transaksi. |
| **Merchant** | `/merchant` | Menampilkan jumlah nama merchant unik dan daftar terminal beserta jenis mesin dan cabang penempatan. Total merchant memakai nama pada penempatan terakhir setiap terminal dalam cakupan filter. Nama kosong diabaikan dan nama yang sama dihitung sekali meski digunakan oleh beberapa terminal. |
| **Laporan, Ekspor & Cetak** | `/laporan` | Menyajikan rekap **harian**, **per cabang**, dan **per mesin** dari satu sumber kueri yang sama. Mendukung ekspor **CSV** (harian, cabang, mesin, atau detail), **XLSX** multi-sheet (4 lembar sekaligus), dan halaman **Cetak** (`/laporan/cetak`) sesuai filter aktif. |
| **Impor Data** | `/impor` | Diakses lewat tombol di topbar. Mendukung unggah berkas **CSV/XLSX** sintetis (maks. `2 MiB` / `2.000` baris) untuk **master mesin** maupun **transaksi**, lengkap dengan validasi kolom, pratinjau sebelum terbit, riwayat batch (`/impor/riwayat`), serta tarik/pulihkan batch. |
| **Pengaturan** | `/pengaturan` | Mengelola akun pengguna (tambah, ubah, reset kata sandi, aktif/nonaktif dengan pemutusan sesi), mengelola cabang (kode dan nama), mengatur cakupan akses cabang tiap akun, serta meninjau log aktivitas (`/pengaturan/aktivitas`). |

---

## Role dan Hak Akses

Aplikasi menggunakan empat role bawaan yang mengatur menu, halaman awal setelah login, dan izin tindakan di sisi server:

| Role | Email Demo | Halaman Awal | Menu & Izin Utama |
| --- | --- | --- | --- |
| **Administrator** | `administrator@edc.test` | Dashboard | Seluruh 6 menu (Dashboard, Monitoring Transaksi, Status EDC, Merchant, Laporan, Pengaturan), termasuk impor data, riwayat batch, ekspor CSV/XLSX, dan cetak. |
| **Operasional** | `operasional@edc.test` | Dashboard | Dashboard, Monitoring Transaksi, Status EDC, Merchant, dan Laporan (hanya baca). |
| **Monitoring** | `monitoring@edc.test` | Dashboard | Dashboard, Monitoring Transaksi, dan Status EDC. |
| **Viewer** | `viewer@edc.test` | Laporan | Hanya halaman Laporan (hanya baca; akses `/pengaturan` dan ekspor ditolak `403`). |

**Kata sandi akun demo** dibuat acak saat proses seeding lokal pertama dan ditampilkan sekali di terminal. Jika lupa, reset kapan saja pada lingkungan lokal dengan:

```powershell
php artisan demo:password Administrator
```

Ganti `Administrator` dengan `Operasional`, `Monitoring`, atau `Viewer` sesuai kebutuhan.

> Secara bawaan, akun demo dapat mengakses semua cabang sintetis. Sistem juga mendukung pembatasan akun ke satu cabang tertentu atau tanpa penugasan cabang.

---

## Teknologi yang Digunakan

- **Backend:** PHP `^8.4`, Laravel `^13.0`
- **Otorisasi:** Spatie Laravel Permission `^7.0`
- **Basis Data:** MySQL 8.4 (pengembangan bersama) atau SQLite (demo cepat); pengujian otomatis memakai SQLite in-memory
- **Frontend:** Blade, Tailwind CSS `^4.1`, Vite `^8.0`, JavaScript, Lucide Icons, Chart.js `^4.5`
- **Ekspor/Impor Spreadsheet:** PhpSpreadsheet `^5.4`

---

## Prasyarat Sistem

- **PHP CLI 8.4+** dengan ekstensi aktif: `PDO`, `pdo_mysql`, `pdo_sqlite`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `simplexml`, `xml`, `xmlreader`, `xmlwriter`, dan `zip` *(ekstensi `pdo_sqlite` tetap diperlukan untuk tes otomatis meski aplikasi memakai MySQL)*
- **Composer 2**
- **Node.js `>=22.12.0`** (disarankan Node.js 24) beserta **npm**
- **MySQL 8.4** *(opsional bila memilih jalur demo SQLite)*
- Koneksi internet saat instalasi dependensi pertama kali

Periksa versi dan ekstensi di PowerShell:

```powershell
php -v
php --ini
php -m
composer --version
node -v
npm -v
```

*(Di Windows, gunakan `Get-Command php` untuk memastikan PHP CLI yang aktif, dan buka terminal baru setelah mengubah `PATH`.)*

---

## Cara Menjalankan Aplikasi

Pastikan terminal berada di folder proyek yang berisi `artisan`, `setup.php`, `composer.json`, dan `package.json`. Proyek ini sudah disiapkan, jadi jangan menjalankan `composer create-project` di dalamnya.

Pilih **salah satu** jalur database per salinan proyek (`setup.php` menolak mengganti koneksi pada `.env` yang sudah ada).

### Jalur A · MySQL (Disarankan)

1. Nyalakan layanan MySQL lalu buat database lokal kosong khusus proyek:

   ```sql
   CREATE DATABASE bsb_echannel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Salin `.env.example` menjadi `.env` (jika `.env` belum ada), lalu sesuaikan kredensial database lokal:

   ```powershell
   if (-not (Test-Path .env)) { Copy-Item .env.example .env }
   notepad .env
   ```

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=bsb_echannel
   DB_USERNAME=root
   DB_PASSWORD=
   ```

   *(Jika kata sandi mengandung spasi atau tanda `#`, apit dengan tanda petik ganda.)*

3. Jalankan skrip setup lalu nyalakan server lokal:

   ```powershell
   php setup.php
   php artisan serve
   ```

4. Catat kredensial akun demo yang tampil di akhir setup, lalu buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

### Jalur B · Demo Cepat dengan SQLite (Tanpa MySQL)

Pada **salinan baru tanpa `.env`**, jalankan dua perintah berikut. Data demo akan disimpan di `database/database.sqlite`:

```powershell
php setup.php --demo
php artisan serve
```

### Apa yang Dikerjakan `setup.php`?

1. Memeriksa ekstensi PHP yang dibutuhkan.
2. Membuat `.env` bila belum ada.
3. Menjalankan `composer install` (mengikuti `composer.lock`).
4. Membersihkan cache konfigurasi dan mengisi `APP_KEY` bila masih kosong.
5. Memasang dependensi frontend (`npm ci`) dan mem-build aset (`npm run build`).
6. Menjalankan migrasi (`php artisan migrate`) dan seeder (`php artisan db:seed`).

Menjalankan ulang `setup.php` mempertahankan kata sandi akun demo dan data contoh yang sudah ada, sekaligus menyelaraskan kembali izin role dari `config/access.php`.

### Penggunaan Sehari-hari

Setelah instalasi pertama selesai, kamu cukup menjalankan:

```powershell
php artisan serve
```

- Hentikan server dengan `Ctrl+C`.
- Saat mengubah CSS atau JavaScript, jalankan `npm run dev` di terminal kedua (atau ulangi `npm run build`).
- Jika `npm.ps1` diblokir oleh kebijakan PowerShell, gunakan `npm.cmd` (mis. `npm.cmd run build`).

### Menjalankan Pengujian Otomatis

```powershell
php artisan test
php artisan route:list --except-vendor
```

Pengujian fitur berjalan di atas **SQLite in-memory** sehingga tidak mengganggu data lokal di MySQL atau `database/database.sqlite`.

---

## Data Demo Bawaan

Seeder lokal (`DemoSeeder`) menyiapkan contoh data sintetis pada periode **18–19 Desember 2026** untuk memudahkan verifikasi:

- **2 cabang:** Cabang `A` dan Cabang `B`
- **3 terminal:** `T01` (EDC · Cabang A · Toko Anggrek), `T02` (EDC · Cabang A · Kedai Melati), dan `T03` (Mini ATM · Cabang B · Koperasi Cemara)
- **3 baris transaksi** dengan total **Rp100.000**:
  - **18 Desember 2026:** `T01` · `ON US` · Rp15.000 dan Rp25.000 *(total Cabang A = Rp40.000)*
  - **19 Desember 2026:** `T03` · `MINI ATM` · Rp60.000 *(total Cabang B = Rp60.000)*
  - `T02` tercatat tanpa transaksi pada kedua hari tersebut

---

## Catatan Aturan Data

- **Identitas data:** cabang dikenali dari `branches.code`, terminal unik dari `machines.terminal_code`, dan setiap transaksi mengacu ke versi penempatan mesin pada `machine_snapshots` (beserta rentang berlaku).
- **Status publikasi:** hanya master mesin dan transaksi dari `import_batches` berstatus `published` yang masuk ke dashboard, monitoring, dan laporan.
- **Filter periode:** tanggal awal dan akhir bersifat inklusif. Mesin tanpa transaksi tetap dihitung sebagai bagian dari populasi mesin.
- **Format nilai:** kolom nominal disimpan sebagai desimal dan kode terminal disimpan sebagai teks agar angka nol di depan tidak hilang.
- **Batasan saat ini:** perhitungan nominal masih menggunakan kolom `NOMINAL` dan menjumlahkan seluruh baris `published` (termasuk indikator baris Rp0 dan potensi pasangan PCODE `MINI ATM`). Klasifikasi transaksi sukses, ID merchant resmi (MID), data QRIS, dan status koneksi mesin langsung masih menunggu sumber data dan keputusan lanjutan.

---

## Pemecahan Masalah

| Gejala | Tindakan |
| --- | --- |
| PHP atau Composer tidak ditemukan | Periksa `PATH` dan buka terminal baru. Pastikan PHP CLI 8.4+ aktif. |
| Ekstensi PHP belum aktif | Jalankan `php --ini` untuk menemukan `php.ini` milik CLI, aktifkan ekstensi yang diminta, lalu cek ulang dengan `php -m`. |
| `SQLSTATE 2002`, `1045`, atau `1049` | Pastikan layanan MySQL aktif, port dan kredensial di `.env` benar, serta database sudah dibuat. Jalankan `php artisan config:clear` setelah mengubah `.env`. |
| Vite manifest tidak ditemukan | Jalankan `npm ci` lalu `npm run build` di folder yang berisi `package.json`. |
| `npm.ps1` diblokir di PowerShell | Gunakan `npm.cmd` atau jalankan lewat Command Prompt. |
| Port `8000` sedang dipakai | Jalankan `php artisan serve --port=8001` lalu buka alamat yang tampil di terminal. |
| Lupa kata sandi akun demo | Jalankan `php artisan demo:password <Role>` di terminal lokal. |

---

## Struktur Proyek dan Dokumentasi

| Lokasi | Isi |
| --- | --- |
| `app/` | Controller, request validasi, middleware akses, model, dan service (`Monitoring/`, `Reports/`, `Imports/`, `SettingsService`). |
| `config/` | Konfigurasi aplikasi termasuk `menu.php` (daftar menu & izin), `access.php` (pemetaan role ke izin), dan `imports.php` (format & batas impor). |
| `database/` | Migrasi skema database serta `RoleSeeder` dan `DemoSeeder`. |
| `resources/` | Template Blade (`layouts/`, `components/`, `pages/`), CSS (`app.css`, `pages/`), dan JavaScript (`app.js`, `pages/`). |
| `routes/` | Definisi rute web (`web.php`, `settings.php`, `imports.php`) dan perintah konsol (`console.php`). |
| `storage/app/private/` | Penyimpanan privat berkas unggahan impor sintetis. |
| `tests/Feature/` | Pengujian otomatis akses role, monitoring, dashboard, laporan, pengaturan, audit, dan impor. |
| `public/` | Pintu masuk web (`index.php`) dan hasil build aset frontend. |

Dokumentasi tambahan:

- [Peta seluruh file proyek](docs/struktur-folder.md)
- [Catatan modul akun, cabang, audit, dan impor](docs/progress-arif.md)

---

## Tim Pengembang

Proyek Kerja Praktik (KP) oleh:

- **Arif** — Akun, hak akses, database, audit, dan impor data
- **Soni** — Antarmuka bersama, dashboard, laporan, ekspor, cetak, dan integrasi
- **Adiel** — Pengolahan data, kueri terpusat, monitoring transaksi, status EDC, dan merchant

---

## Rujukan Teknis

- [Instalasi Laravel](https://laravel.com/docs/13.x/installation)
- [Blade dan Komponen](https://laravel.com/docs/13.x/blade)
- [Otorisasi Laravel](https://laravel.com/docs/13.x/authorization)
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission/v7/introduction)
- [Tailwind CSS dan Laravel (Vite)](https://tailwindcss.com/docs/installation/framework-guides/laravel/vite)
- [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/en/latest/)
