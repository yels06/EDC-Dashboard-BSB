# E-Channel · Monitoring EDC dan Mini ATM

Fondasi Laravel untuk tim KP. Gunakan salinan lokal dan data sintetis. Dokumen ini mengikuti Checklist GitHub EDC v2, terutama S01, S02, D01–D03, AD02, AR01–AR03, dan keputusan K01.

## Pembagian tugas tim

| Anggota   | Tanggung jawab utama                                      | Hasil yang diserahkan ke tim                                                        |
| --------- | --------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| **Arif**  | Akun, hak akses, database dan impor                       | Skema tabel, aturan akses cabang dan data impor yang sudah lolos validasi           |
| **Soni**  | Tampilan bersama, dashboard, laporan dan integrasi        | Komponen antarmuka, grafik, rekap, ekspor, cetak dan versi aplikasi hasil integrasi |
| **Adiel** | Pengolahan data, transaksi, status EDC, merchant dan QRIS | Kueri bersama, statistik, halaman monitoring, CSV detail dan data uji               |

Setiap anggota mengerjakan tampilan, logika, pengujian dan dokumentasi modulnya. Bagian 3 juga mencakup fitur yang masih direncanakan.

## 1. Pilih cara menjalankan proyek

Ekstrak ZIP. Buka folder `bsb-echannel` (atau `edc-dashboard-bsb`) di VS Code dan pilih **Terminal → New Terminal**. Pastikan `artisan`, `setup.php`, `composer.json` dan `package.json` terlihat di folder aktif. Proyek sudah dibuat, jadi jangan menjalankan `composer create-project` di dalamnya.

Gunakan PHP CLI 8.4, Composer 2, Node.js 24 dengan npm dan MySQL 8.4 untuk pengembangan bersama. Siapkan akses internet pada instalasi pertama. Periksa alat yang terbaca di terminal.

```powershell
php -v
php --ini
php -m
composer --version
node -v
npm -v
```

Aktifkan PDO, pdo_mysql, pdo_sqlite, curl, dom, fileinfo, gd, mbstring, simplexml, xml, xmlreader, xmlwriter dan zip. Composer memeriksa persyaratan lain. Gunakan `php --ini` untuk memilih php.ini milik CLI. Di Windows, `Get-Command php` menunjukkan PHP yang aktif. Buka terminal baru setelah mengubah PATH. Tes otomatis memerlukan pdo_sqlite meski aplikasi memakai MySQL.

### A. MySQL untuk tim

1. Nyalakan layanan MySQL. Di MySQL Workbench, buat basis data lokal kosong khusus proyek. Gunakan nama berbeda jika nama ini sudah terpakai. Akun lokal perlu izin membuat tabel dan membaca serta menulis pada basis data tersebut.

```sql
CREATE DATABASE bsb_echannel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. Di PowerShell dari folder proyek, salin contoh konfigurasi sekali. Bila .env sudah ada, langsung sunting file itu.

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

3. Isi koneksi lokal. Ganti nama akun, port dan kata sandi sesuai komputer. Jika kata sandi mengandung spasi atau tanda pagar, apit dengan tanda petik ganda. Simpan lalu tutup editor.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bsb_echannel
DB_USERNAME=root
DB_PASSWORD=
```

4. Jalankan perintah ini satu per satu. Simpan kredensial demo yang tampil di akhir setup, lalu buka [http://127.0.0.1:8000](http://127.0.0.1:8000).

```powershell
php setup.php
php artisan serve
```

### B. Demo cepat dengan SQLite

Pada **salinan baru tanpa .env**, jalankan dua perintah ini. Tidak perlu membuat database MySQL untuk jalur ini. SQLite menyimpan data lokal di `database/database.sqlite`.

```powershell
php setup.php --demo
php artisan serve
```

Pilih satu jalur per salinan. Skrip menolak mengganti koneksi yang sudah ada. Gunakan salinan baru untuk mencoba jalur lain. Database lokal tiap anggota berdiri sendiri.

### Apa yang dikerjakan skrip

Skrip mengecek ekstensi, membuat .env bila belum ada, menjalankan `composer install`, membersihkan cache konfigurasi, mengisi APP_KEY bila kosong, memasang aset dengan `npm ci`, lalu menjalankan `npm run build`, `php artisan migrate`, dan `php artisan db:seed`. Urutan ini juga bisa dipakai manual. Jika memasang manual, jalankan `php artisan key:generate` hanya ketika APP_KEY kosong. Instalasi memakai composer.lock dan package-lock.json. Skema izin Spatie sudah ada di migrasi proyek.

Setup ulang mempertahankan kata sandi akun demo dan contoh transaksi yang sudah dibuat. Seeder role menyelaraskan kembali izin role dengan `config/access.php`. Gunakan setup hanya pada database pengembangan khusus proyek. Setelah instalasi pertama, jalankan `php artisan serve` saja. Hentikan server dengan Ctrl+C. Saat mengubah JS atau CSS, jalankan `npm run dev` di terminal kedua atau ulangi `npm run build`.

## 2. Empat role pengguna

| Role          | Akun lokal             | Halaman awal | Menu yang terlihat                                                   |
| ------------- | ---------------------- | ------------ | -------------------------------------------------------------------- |
| Administrator | administrator@edc.test | Dashboard    | Keenam menu termasuk Pengaturan                                      |
| Operasional   | operasional@edc.test   | Dashboard    | Dashboard, Monitoring Transaksi, Status EDC, Merchant, Laporan       |
| Monitoring    | monitoring@edc.test    | Dashboard    | Dashboard, Monitoring Transaksi, Status EDC                          |
| Viewer        | viewer@edc.test        | Laporan      | Hanya Laporan untuk dibaca                                           |

Kata sandi tiap akun dibuat acak saat seeding lokal pertama dan ditampilkan sekali di terminal. Jangan unggah kredensial ke Git. Jika lupa, jalankan `php artisan demo:password Viewer`. Ganti Viewer dengan Administrator, Operasional, atau Monitoring sesuai kebutuhan. Perintah ini hanya untuk akun demo pada lingkungan local.

K01 masih menunggu persetujuan pembimbing. Akses impor, riwayat batch, ekspor dan cetak aplikasi dicadangkan untuk Administrator. [Progres Arif](docs/progress-arif.md) menjelaskan pengelolaan akun, cabang, audit dan impor sintetis. Ekspor mencakup rekap harian, per cabang, per mesin dan detail transaksi. CSV memuat jenis laporan yang dipilih. XLSX memuat keempatnya dalam lembar terpisah. Izin cetak mengatur halaman cetak khusus aplikasi. Setiap akun demo awal bisa melihat semua cabang sintetis. Pengujian juga mencakup akun terbatas ke satu cabang dan tanpa penugasan.

## 3. Struktur folder dan pemilik

Lihat [peta seluruh file](docs/struktur-folder.md) untuk nama dan letak file. Folder tampilan dikelompokkan menurut fitur. Satu halaman, misalnya Laporan, dipakai oleh semua role yang berhak. Izin menentukan menu, tindakan, dan rute yang dapat diakses.

| Folder atau file                                                     | Isi dan pemilik                                                                                                                             |
| -------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------- |
| `bootstrap/app.php`, `bootstrap/providers.php`                       | Konfigurasi awal aplikasi dan provider. Soni                                                                                                |
| `routes/web.php`, `routes/console.php`                               | Rute web, pemeriksaan izin dan perintah akun lokal. Soni dan Arif                                                                           |
| `config/menu.php`                                                    | Enam menu, ikon, urutan, serta izin per halaman. Soni dan Arif                                                                              |
| `config/access.php`                                                  | Pemetaan awal role ke izin. Arif                                                                                                            |
| `app/Models/User.php`                                                | Akun, role dan halaman awal. Arif                                                                                                           |
| `app/Http/Controllers/Auth/`, `app/Http/Middleware/`                 | Login, logout dan penonaktifan sesi. Arif                                                                                                   |
| `app/Http/Requests/PeriodRequest.php`                                | Validasi tanggal, cabang, kanal dan pencarian. Adiel                                                                                        |
| `app/Http/Controllers/MonitoringController.php`                      | Meneruskan filter dan hasil kueri ke view fitur. Adiel mengelola filter dan data. Soni mengintegrasikan dashboard dan laporan               |
| `app/Services/Monitoring/MonitoringData.php`                         | Kueri terpusat, cabang, aktivitas mesin dan agregasi. Adiel (rekap cabang & indikator kualitas data oleh Soni)                              |
| `app/Services/Reports/`, `app/Http/Controllers/ReportController.php` | Rekap harian/cabang/mesin/detail, CSV, XLSX multi-sheet dan cetak. Soni mengelola laporan dan cetak. Adiel menyediakan kueri dan CSV detail |
| `app/Services/Imports/`                                              | Arif mengelola pembacaan CSV/XLSX, validasi, pratinjau, publikasi dan pemulihan batch                                                       |
| `database/migrations/`                                               | Skema akses dan operasional. Arif menyepakati relasi data dengan Adiel                                                                      |
| `database/seeders/`                                                  | RoleSeeder untuk Arif dan DemoSeeder untuk data uji Adiel                                                                                   |
| `resources/views/layouts/`                                           | app.blade.php untuk halaman internal dan auth.blade.php untuk login. Soni                                                                   |
| `resources/views/components/`                                        | sidebar, topbar, brand, period-filter, stats, stat-card, badge dan tabel. Soni                                                              |
| `resources/views/pages/`                                             | Satu subfolder untuk setiap fitur. Lihat pembagian di bawah                                                                                 |
| `resources/css/app.css`                                              | Gaya global, navigasi dan komponen bersama. Soni                                                                                            |
| `resources/css/pages/`, `resources/js/pages/`                        | CSS dan JS khusus halaman. Pemilik modul masing-masing                                                                                      |
| `resources/js/app.js`, `vite.config.js`                              | Ikon, menu kecil, interaksi umum dan Vite. Soni                                                                                             |
| `storage/app/private/`                                               | Lokasi privat unggahan sintetis. Arif                                                                                                       |
| `tests/Feature/`                                                     | RoleTest, MonitoringTest, DashboardReportTest, ReportEnhancementTest serta tes akun, audit, hak akses dan impor.                            |
| `public/`                                                            | Pintu masuk web dan hasil build. Arahkan web server hanya ke folder ini                                                                     |

Konfigurasi standar lainnya mengikuti bawaan Laravel. Koneksi memakai nilai dari .env. Akun menggunakan Eloquent serta Spatie Laravel Permission. Kueri rekap menggunakan Laravel Query Builder. Tampilan memakai Blade, Tailwind CSS 4, JavaScript, Lucide dan Chart.js melalui Vite.

### Pembagian halaman dalam `resources/views/pages/`

| Pemilik | Lokasi                      | Pekerjaan berikutnya                                                                                                                                     |
| ------- | --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Arif    | `auth/`, `pengaturan/`      | AR04–AR08 · Kelola akun, cabang, izin dan log aktivitas. Uji penonaktifan sesi dan akses langsung lewat URL.                                             |
| Arif    | `impor/`                    | C02–C08 · Baca XLSX dan CSV, validasi kolom, periksa duplikasi, tampilkan pratinjau, konfirmasi, riwayat dan pemulihan batch.                            |
| Soni    | `dashboard/`, `laporan/`    | S03–S08 · Statistik, grafik, rekap cabang/mesin (S04), ekspor CSV/XLSX multi-sheet (S05), lalu integrasi penuh (S06–S08).                                |
| Soni    | `laporan/cetak.blade.php`   | D04–D08 · Jaga konsistensi tampilan bersama dan uji hasil cetak dengan filter yang sama seperti halaman laporan.                                         |
| Adiel   | `transaksi/`, `status-edc/` | AD03–AD08 · Terapkan filter, pencarian, perhitungan nominal, riwayat aktivitas mesin dan ekspor CSV detail.                                              |
| Adiel   | `merchant/`                 | D04–D08 · Tampilkan daftar dan detail merchant, relasi mesin serta statistik transaksi. Sumber QRIS dan identitas merchant menunggu konfirmasi.          |

Kode tugas mengikuti checklist awal. Soni dan Adiel berbagi tugas D04–D08 sesuai cakupan pada tabel.

Setiap halaman memakai `index.blade.php` kecuali login dan tampilan cetak. Komponen bersama dipanggil dari layout lewat `<x-sidebar />` dan `<x-topbar />`. Koordinasikan perubahan CSS global dengan Soni. Simpan gaya satu halaman di `resources/css/pages/nama-fitur.css` lalu impor dari `app.css`. Jangan menyalin seluruh template untuk tiap role.

### Alur satu permintaan

Contoh `GET /laporan?start=2026-12-18&end=2026-12-19&branch=A`. Setelah login dan pemeriksaan akun aktif, middleware memeriksa izin reports.view. PeriodRequest memvalidasi rentang tanggal. MonitoringData membatasi data ke cabang yang diizinkan, lalu menghitung hasil. MonitoringController menyajikan Blade. Unduhan melewati pemeriksaan reports.export dan memakai kueri yang sama.

Untuk menambah menu, buat folder view dan pasang pengendali di `routes/web.php`. Tambahkan entri `config/menu.php` beserta nama izin. Perbarui `config/access.php` dan jalankan `php artisan db:seed --class=RoleSeeder` setelah `php artisan config:clear`. Tambahkan ikon ke `resources/js/app.js` dan kasus uji ke RoleTest. Tindakan baru di luar menu memerlukan rute dan pemeriksaan izinnya sendiri.

## 4. Kontrak data awal

Cabang diidentifikasi oleh `branches.code`. Kode terminal unik ada di `machines.terminal_code`. Setiap transaksi mengacu ke versi data mesin pada `machine_snapshots`, yang menyimpan cabang, nama merchant, dan rentang berlaku. `import_batches` menandai sumber data. Hanya versi dan transaksi dari batch berstatus `published` yang masuk ke rekap. Kolom nominal memakai desimal, kode terminal disimpan sebagai teks. Halaman demo menampilkan rupiah bulat sesuai data uji.

Tanggal awal dan akhir bersifat inklusif. Periode awal 18–19 Desember 2026 mengikuti contoh AD02. Filter kanal mengubah aktivitas pada populasi mesin yang sama. Kolom NOMINAL digunakan sementara hingga K03 diputuskan. Jumlah baris belum menyatakan jumlah transaksi sukses. Nama merchant tidak dijadikan ID unik. Mesin tanpa transaksi tetap dihitung dalam populasi. Sumber QRIS, MID resmi, serta status koneksi menunggu K04 dan K05.

## 5. Checklist verifikasi lokal

- [ ] Jalankan `php artisan route:list --except-vendor` dan `php artisan test`. Tes berjalan di SQLite dalam memori.
- [ ] Masuk sebagai Administrator dan periksa enam menu. Impor ada di topbar.
- [ ] Pada 18–19 Desember 2026, periksa 3 mesin, 3 baris, Rp100.000, 2 mesin bertransaksi dan 1 tanpa transaksi.
- [ ] Pilih 18 Desember saja untuk T01 dengan Rp15.000 dan Rp25.000. Pada 19 Desember hanya T03 dengan Rp60.000. T02 tetap tanpa transaksi.
- [ ] Pilih Cabang A di Laporan. Pastikan rekap harian, cabang, dan mesin sama-sama berjumlah Rp40.000. CSV dan XLSX rekap harus berisi satu hari, dua baris transaksi dan Rp40.000. Cetak harus memakai filter yang sama.
- [ ] Masuk sebagai Operasional lalu Monitoring. Periksa masing-masing 5 dan 3 menu.
- [ ] Masuk sebagai Viewer. Pastikan hanya Laporan terlihat dan `/pengaturan` serta `/laporan/ekspor/csv` menghasilkan 403.
- [ ] Keluar lalu buka `/dashboard`. Sistem meminta login kembali.

### Perbaikan masalah awal

| Gejala                            | Tindakan                                                                                                                             |
| --------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| PHP atau Composer tidak ditemukan | Periksa PATH dan buka terminal baru. Pastikan PHP CLI versi 8.4 aktif                                                                |
| Ekstensi PHP belum aktif          | Buka php.ini dari hasil `php --ini`. Aktifkan ekstensi yang disebutkan lalu cek ulang dengan `php -m`                                |
| SQLSTATE 2002, 1045, atau 1049    | Periksa layanan MySQL dan port, kredensial akun, lalu keberadaan database. Jalankan `php artisan config:clear` setelah mengubah .env |
| Vite manifest tidak tersedia      | Jalankan `npm ci` lalu `npm run build` dari folder yang memuat package.json                                                          |
| npm.ps1 diblokir di PowerShell    | Gunakan `npm.cmd` untuk perintah npm manual atau buka Command Prompt                                                                 |
| Port 8000 sedang dipakai          | Jalankan `php artisan serve --port=8001` dan buka alamat yang dicetak terminal                                                       |
| Lupa kata sandi uji               | Jalankan `php artisan demo:password Administrator` lalu simpan kata sandi baru di komputer lokal                                     |

## 6. Kerja kelompok

### Koordinasi antarmodul

1. **Arif dan Adiel** menyepakati struktur tabel, kunci relasi dan contoh data uji. Arif mengelola migrasi. Adiel menyesuaikan kueri dan `DemoSeeder`.
2. **Adiel dan Soni** menyepakati nama kolom, filter dan hasil perhitungan. Dashboard, laporan, ekspor dan cetak memakai kueri yang sama untuk metrik yang sama.
3. **Soni dan Arif** menyelaraskan menu, rute dan izin. Arif memeriksa pembatasan di server. Soni memeriksa menu yang tampil untuk setiap role.
4. **Seluruh anggota** menjalankan pengujian modul masing-masing. Soni mengoordinasikan pengujian integrasi menggunakan checklist di bagian 5.

### Alur GitHub

Soni menyiapkan repositori privat dan branch `develop`. Buat branch fitur dari `develop` sesuai pekerjaan.

| Anggota | Contoh branch                                        |
| ------- | ---------------------------------------------------- |
| Arif    | `feature/auth-settings`, `feature/database-import`   |
| Soni    | `feature/ui-components`, `feature/dashboard-reports` |
| Adiel   | `feature/monitoring-edc`, `feature/merchant-qris`    |

Ajukan pull request ke `develop`. Sertakan ID tugas, cara menguji, hasil yang diharapkan dan bukti dengan data sintetis. Minta anggota lain mencoba ulang sebelum Soni menggabungkan perubahan. Gunakan `main` untuk versi stabil yang sudah diuji bersama.

Simpan hanya kode, migrasi, contoh konfigurasi dan data sintetis di Git. Jangan sertakan .env, kata sandi, file bank, HTML lama yang masih memuat data bank, hasil ekspor, dump SQL atau kredensial. Versi ini disiapkan untuk demo lokal. Integrasi data asli, retensi, pencadangan dan deployment menunggu pengembangan serta keputusan K01–K06.

### Rujukan teknis

- [Instalasi Laravel](https://laravel.com/docs/13.x/installation)
- [Blade dan komponen](https://laravel.com/docs/13.x/blade)
- [Otorisasi Laravel](https://laravel.com/docs/13.x/authorization)
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission/v7/introduction)
- [Tailwind CSS dan Laravel](https://tailwindcss.com/docs/installation/framework-guides/laravel/vite)
- [PhpSpreadsheet](https://phpspreadsheet.readthedocs.io/en/latest/)
