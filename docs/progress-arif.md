# Progres Arif · E-Channel EDC dan Mini ATM

**22 Desember 2026 · Branch `arif` · Demo lokal dengan data sintetis**

## Ringkasan pemeriksaan

Repository `yels06/EDC-Dashboard-BSB` awalnya bersih di `main`. Setelah `git fetch origin`, branch lokal `arif` dibuat dengan pelacakan langsung ke `origin/arif`. Kedua ujung branch sama. Tidak ada merge, commit, atau push.

Fondasi sudah memiliki login dan logout, pembatasan percobaan, empat peran Spatie, middleware akun aktif, halaman 403, filter cabang pada rekap, relasi transaksi ke penempatan mesin, serta pemeriksaan status `published`. Pengaturan awal hanya menampilkan matriks. Halaman impor belum menerima berkas. Tidak ada `AGENTS.md` dalam proyek.

Mesin ini memiliki PHP 8.4.20, Composer 2.9.5, Node.js 25.9.0, npm 11.12.1 dan klien MySQL 8.4.9. Node yang terpasang memenuhi syarat proyek dan Vite. Lockfile memasang Laravel 13.48.0, Spatie Permission 7.4.2, PhpSpreadsheet 5.13.0, Tailwind CSS 4.3.5, Vite 8.4.5, Chart.js 4.6.3 dan Lucide 0.577.0. Tidak ada dependensi baru. `composer check-platform-reqs --lock` lulus. PDO MySQL dan SQLite, GD, XML, mbstring, fileinfo, curl dan ZIP aktif.

Sebelumnya belum ada `.env`, database SQLite, `vendor`, atau `node_modules`. Dua layanan MySQL berjalan tanpa konfirmasi database khusus proyek. Demo menggunakan `.env` baru dengan `APP_ENV=local`, debug nonaktif, dan SQLite baru di `database/database.sqlite`. Instalasi mengikuti kedua lockfile. Empat migrasi awal dan seeder lokal berhasil, tanpa koneksi ke MySQL atau sistem bank.

## Tindak lanjut review Arif

Sesi ini dimulai di `arif` dengan 15 berkas terlacak berubah dan 49 berkas baru. Perubahan hanya menyentuh layanan impor, satu migrasi tambahan, tes dan dokumentasi. Pengujian sesi ini hanya memakai SQLite `:memory:`. Tidak ada perubahan pada `.env` atau database di disk.

### Pemetaan cabang saat publikasi

Sebelumnya, pemeriksaan jumlah baris dan himpunan ID tidak membedakan pasangan A → 1, B → 2 dari A → 2, B → 1. Tes melewatkan X01 di A dan X02 di B melalui pratinjau, lalu menukar kode melalui Pengaturan menggunakan kode perantara. Kedua ID tetap ada. Versi awal menerbitkan batch ke cabang yang tertukar.

Sekarang `Inspection` menyimpan kode ternormalisasi sebagai teks per ID cabang. Pratinjau merekam pasangan tersebut pada `import_batch_branches`. Di dalam transaksi publikasi, layanan memeriksa kode pada cabang yang dikunci, lalu membandingkan pasangan hasil validasi ulang secara ketat dalam urutan ID sebelum memanggil `BatchWriter`. Urutan baris berkas tidak memengaruhi hasil. Kode `1` dan `001` tetap berbeda.

Jika kode berubah atau bukti lama tidak ada, sistem meminta unggah ulang untuk membuat pratinjau baru. Batch tetap berstatus `preview`, tidak ada mesin, penempatan atau transaksi yang ditambahkan, dan audit mencatat `import.publish` dengan hasil `failed`. Kode pada relasi lama dibiarkan kosong karena kode saat ini tidak membuktikan pemetaan historis. Riwayat, penarikan dan pemulihan batch yang sudah terbit tetap menggunakan ID cabang. Kebijakan perubahan kode di `SettingsService::saveBranch()` tetap berlaku.

### Hasil tes sesi review

| Pemeriksaan | Sebelum perbaikan | Sesudah perbaikan |
| --- | --- | --- |
| Pratinjau X01/A dan X02/B setelah kode ditukar | Salah terbit | Ditolak, audit gagal |
| Pratinjau lama tanpa bukti kode | Salah terbit | Diminta pratinjau baru, audit gagal |
| Akun satu cabang, kode berubah dari `1` ke `001` | HTTP 403 tanpa petunjuk | Diminta pratinjau baru, audit gagal |
| Kode `001` dan `1` dalam urutan terbalik, pemulihan batch lama, batas K02 dan masa berlaku terbuka | Lulus | Tetap lulus |
| Angka sumber, rekap, CSV dan XLSX untuk kedua skenario pecahan | Lulus | Tetap lulus |
| HTML dashboard, transaksi, laporan dan cetak | 8 kasus gagal | 8 kasus masih gagal, menunggu koordinasi |

Gabungan `ImportWorkflowTest` dan `ImportNominalTest` mula-mula menghasilkan 3 gagal dan 15 lulus. Sesudah perbaikan, semua 18 kasus lulus. Suite aktif lengkap lulus **54 tes dengan 1.089 asersi**. `php artisan route:list --except-vendor` menampilkan 33 rute, `npm.cmd run build` berhasil dan `git diff --check` bersih. Tes lama tidak dihapus atau dinonaktifkan.

Tes memakai CSV yang diunduh langsung dari HTML halaman Impor. T01 di cabang A menambah Rp12.500 pada 20 Desember. Rekap 18–19 Desember tetap Rp100.000 di setiap tahap. Untuk rentang 18–20 Desember, total pratinjau Rp100.000, setelah publikasi Rp112.500, setelah unggah ulang yang ditolak Rp112.500, saat ditarik Rp100.000, dan setelah dipulihkan Rp112.500. Hanya empat baris transaksi tersimpan termasuk tiga dari seeder.

Pada 20–21 Desember untuk cabang A, ON US, T01, nominal 12000.25 dan 7000.50 tetap berjumlah 19000.75. Dua hari masing-masing 10000.25 tetap berjumlah 20000.50. CSV dan sel numerik XLSX sesuai dengan nilai harian pada filter yang sama. HTML saat ini menampilkan total Rp19.001 dan Rp20.001. Lihat [reproduksi dan usulan tampilan untuk Soni dan Adiel](review/nominal-pecahan.md). K03, kolom NOMINAL, logika perhitungan dan aturan status transaksi tidak berubah.

### Tes baru dan cara mengulang

| Berkas | Metode baru |
| --- | --- |
| [ImportWorkflowTest.php](../tests/Feature/ImportWorkflowTest.php) | `test_swapping_branch_codes_after_preview_blocks_publication_even_with_the_same_ids`, `test_scoped_preview_requires_the_original_code_even_after_a_numeric_rename`, `test_numeric_branch_codes_are_preserved_in_reverse_file_order` |
| [ImportWorkflowTest.php](../tests/Feature/ImportWorkflowTest.php) | `test_legacy_preview_without_code_evidence_must_be_recreated`, `test_published_legacy_batch_keeps_history_and_recovery_after_renumbering`, `test_same_day_supplement_and_move_from_open_placement_remain_blocked` |
| [ImportNominalTest.php](../tests/Feature/ImportNominalTest.php) | `test_fractional_nominal_survives_publication_and_both_exports` dengan dua set data, `test_downloadable_csv_reconciles_after_publish_replay_withdraw_and_restore` |
| [DecimalRenderingTest.php](review/DecimalRenderingTest.php) | `test_rupiah_per_day_and_total_keep_cents` dengan dua set data untuk empat halaman, khusus reproduksi terpisah di luar suite aktif |

Jalankan di terminal PowerShell khusus tes. Perintah terakhir mereproduksi masalah HTML dan saat ini keluar dengan kode 1.

```powershell
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
php artisan test tests/Feature/ImportWorkflowTest.php tests/Feature/ImportNominalTest.php
php artisan test
php artisan test docs/review/DecimalRenderingTest.php
```

## Checklist

- [x] **A** · Verifikasi repository, perangkat, ekstensi, lockfile, lingkungan lokal, migrasi dan seeder.
- [x] **B / AR04–AR08** · Login, validasi, sesi, logout, 403, pembatasan percobaan dan pencabutan sesi lama.
- [x] **C** · Cari, filter, paginasi, buat dan ubah akun, penugasan peran/cabang, aktivasi, deaktivasi, reset kata sandi serta perlindungan Administrator terakhir.
- [x] **D** · Daftar, tambah, ubah dan hapus cabang yang bebas relasi. Pembatasan cabang mencakup URL langsung, kueri, impor, riwayat, ekspor dan tindakan batch.
- [x] **E** · Tiga migrasi tambahan, pemeriksaan penempatan historis, kode teks, nominal, duplikasi, periode dan bukti pemetaan cabang.
- [x] **F / C02–C08** · CSV/XLSX, validasi, pratinjau privat, konfirmasi, publikasi atomik, riwayat, penarikan dan pemulihan. Antarmuka sumber tersedia untuk adapter berikutnya.
- [x] **G** · Audit login, logout, pencabutan sesi, akun, peran, cakupan, cabang dan tahap impor. Riwayat aktivitas menggunakan paginasi.
- [ ] Koordinasikan tampilan pecahan dan label Status EDC dengan Soni dan Adiel. Jalankan ulang reproduksi HTML sesudah perubahan disetujui.
- [ ] Uji integrasi dan konkurensi di MySQL 8.4 pengembangan yang telah dikonfirmasi. Ukur waktu pemrosesan dan penggunaan memori dengan volume yang disepakati.
- [ ] Konfirmasi aturan bisnis, keamanan, retensi dan sumber data dengan PIC. Koneksi ODBC, penarikan terjadwal dan penggunaan data riil belum diaktifkan.

## Menjalankan demo

Di PowerShell dari `D:\KP\EDC-Dashboard-BSB`, pastikan `git branch --show-current` menghasilkan `arif`. **Migrasi baru untuk `preview_code` hanya dijalankan di database tes dalam memori.** Instalasi lama perlu menerapkan migrasi ini sebelum mencoba impor di browser, setelah tujuan database pengembangan dikonfirmasi dan migrasi diizinkan. Jika kata sandi demo belum disimpan, buat kata sandi lokal sekali di terminal pribadi dengan perintah berikut.

```powershell
php artisan demo:password Administrator
```

Perintah menghasilkan kata sandi acak baru dan mencabut sesi lama akun itu. Jangan menyalin keluarannya ke Git, tangkapan layar atau log. Perintah hanya untuk akun demo yang masih memakai email awal di lingkungan lokal. Jika server belum berjalan, jalankan berikut ini.

```powershell
php artisan serve --host=127.0.0.1 --port=8000
```

1. Buka [halaman masuk](http://127.0.0.1:8000/login) dan gunakan email demo `administrator@edc.test`.
2. Buka **Pengaturan → Cabang**. Buat kode `001` dan periksa bahwa nol di depan tetap ada. Di **Pengguna**, tambah akun dengan peran dan cabang yang dipilih. Klik nama atau **Kelola** untuk mengubahnya. Uji akun lain di jendela privat.
3. Pada **Impor data**, unduh contoh CSV sintetis. Coba contoh transaksi dengan jenis **Transaksi** dan kanal **ON US**. Master T01 sudah disediakan seeder. Klik **Periksa dan pratinjau**, lalu cek dashboard sebelum konfirmasi.
4. Setelah **Konfirmasi dan publikasikan**, lihat [laporan 20 Desember](http://127.0.0.1:8000/laporan?start=2026-12-20&end=2026-12-20&branch=A) pada database demo awal. Contoh menambah satu baris Rp12.500 untuk cabang A. Filter awal 18–19 Desember tetap Rp100.000. Impor ulang contoh yang sama harus ditolak.
5. Buka **Riwayat impor → Detail**. Tarik batch contoh untuk mengeluarkannya dari rekap, lalu pulihkan. Buka **Pengaturan → Riwayat aktivitas** untuk memeriksa pelaku, waktu, tindakan, objek dan hasil. Batch contoh bawaan seeder hanya dapat dibaca.

Untuk salinan baru tanpa `.env` dan tanpa database demo, README menyediakan `php setup.php --demo`. Untuk instalasi lama, periksa tujuan database pengembangan terlebih dahulu. Hanya jika terverifikasi lokal, cek `php artisan migrate:status` dan terapkan migrasi yang tertunda dengan `php artisan migrate`. Jangan menimpa konfigurasi, kunci, atau kredensial yang sudah ada.

## Hak akses dan sesi

- Matriks empat peran di `config/access.php` dan tujuh menu tetap. Form pengaturan memakai `settings.manage`. Sebagai pembatas pengaman, hanya Administrator aktif dengan akses seluruh cabang yang dapat mengelola akun/cabang atau membaca audit global. Administrator satu cabang hanya dapat melihat matriks Pengaturan. Minimal satu Administrator aktif dengan akses global harus tetap ada.
- Akun memakai satu peran dari daftar Administrator, Operasional, Monitoring dan Viewer. Pilih seluruh cabang, satu cabang, atau belum ditugaskan. Tanpa penugasan dan tanpa akses global, halaman data mengembalikan 403. Logout tetap tersedia. Deaktivasi mempertahankan riwayat akun.
- Login dibatasi 6 kali per menit per kombinasi email dan IP serta 30 kali per menit per IP. Sesi diregenerasi saat masuk dan dibatalkan saat keluar. Perubahan email, peran, cakupan, kata sandi atau status mengubah versi sesi. Permintaan web berikutnya menolak sesi lama, termasuk setelah aktivasi kembali. Sesi sebelum migrasi perlu masuk ulang.
- Untuk formulir akun, batas teknis sementara adalah minimal 12 karakter dan maksimal 72 byte sesuai penggunaan bcrypt. Kata sandi dikonfirmasi dan di-hash. Semua formulir perubahan memakai CSRF dan pemeriksaan izin server.
- `imports.create` mengizinkan unggah serta pratinjau milik pengunggah. Administrator dengan izin tersebut dapat memeriksa dan mengonfirmasi pratinjau dalam cakupannya. `imports.history` mengizinkan daftar riwayat dan detail batch terbit atau ditarik. Penarikan/pemulihan memerlukan Administrator dan kedua izin. Satu cabang hanya boleh melihat batch yang sepenuhnya berada di cabang itu. Batch campuran dan batch lama tanpa bukti cakupan disembunyikan dari akun terbatas.
- Audit hanya menyimpan ID pelaku, kode aktivitas, tipe dan ID objek, hasil dan waktu. Percobaan masuk yang gagal tidak mengaitkan email masukan dengan pelaku terverifikasi. Isi berkas, nama asli unggahan, kata sandi, token, nilai transaksi dan pesan SQL tidak disalin ke tabel audit.

## Kontrak impor sementara

Gunakan hanya data sintetis. Pemetaan di [config/imports.php](../config/imports.php) dapat disesuaikan setelah konfirmasi. Semua header wajib ada tepat sekali. Urutan boleh berbeda. Setiap lembar XLSX wajib memiliki header meskipun tanpa baris. Minimal satu baris data per berkas.

| Sumber | Lembar XLSX atau satu pilihan CSV | Header |
| --- | --- | --- |
| Master | EDC dan MINI ATM | `TERMINAL,CABANG,MERCHANT,MULAI,SELESAI` |
| Transaksi | ON US, OFF US dan MINI ATM | `TERMINAL,CABANG,TANGGAL,JAM,KANAL,NOMINAL` |

- CSV UTF-8 dengan koma atau titik koma, satu catatan per baris, maksimal 8 KiB per baris. Satu jenis dan kanal per berkas. XLSX dibaca dengan PhpSpreadsheet tanpa menghitung formula. Sel formula, sel kode numerik, arsip terenkripsi atau bermakro ditolak.
- Batas demo 2 MiB per berkas, 2.000 baris data, 8 MiB setelah penguraian XLSX dan 256 anggota arsip. Pratinjau memperlihatkan hingga 10 baris. Ringkasan menyimpan jumlah kesalahan serta 100 kesalahan pertama menurut lembar, nomor baris, kolom dan alasan.
- Kode terminal dan cabang berbentuk teks dengan huruf ASCII, angka, titik, garis bawah atau tanda hubung. Panjang maksimum 48 dan 32 karakter. Cabang dinormalisasi ke kapital. Penulisan terminal harus konsisten. Kode `1` dan `001` berbeda.
- Tanggal `YYYY-MM-DD` dan jam `HH:MM:SS` atau nilai Excel asli yang sesuai. Rentang penempatan inklusif. Nilai SELESAI boleh kosong untuk rentang terbuka. T01 memiliki penempatan terbuka di cabang A sejak 18 Desember 2026. Unggahan master T01 ke B mulai 20 Desember ditolak karena periodenya beririsan. Sistem belum menutup penempatan lama secara otomatis. Untuk simulasi perpindahan gunakan terminal baru dengan periode tertutup yang berurutan. Penempatan yang ditarik tetap mencadangkan rentangnya agar dapat dipulihkan. Prosedur penutupan dan koreksi menunggu keputusan tim dan PIC.
- Nominal menggunakan titik desimal, tanpa pemisah ribuan, maksimal dua angka desimal. Gunakan sel teks untuk angka Excel lebih dari 15 digit signifikan. Nilai disiapkan sebagai string desimal untuk `DECIMAL(20,2)`. SQLite dapat menyimpan pecahan sebagai REAL. Validasi menolak nominal yang kehilangan presisi dua desimal saat konversi lokal. Kelayakan finansial tetap perlu diuji pada MySQL.
- Sementara ini **ON US/OFF US** dipetakan ke EDC dan **MINI ATM** ke Mini ATM. Transaksi wajib memiliki satu penempatan terbit pada cabang dan tanggal terkait. Setiap versi menyimpan merchant dan cabang sendiri. Tidak ada interpretasi status sukses/gagal.
- Sambil menunggu K02, baris identik setelah normalisasi dalam satu berkas ditolak. Antarbatch, rentang tanggal terawal sampai terakhir per cabang dan kanal diperiksa terhadap semua batch terbit, termasuk seeder. Rentang yang beririsan ditahan seluruhnya, termasuk hari kosong di tengah rentang. **Transaksi tambahan yang sah pada hari, cabang dan kanal yang sama bisa ikut ditolak**, meskipun terminal dan waktunya berbeda. Contohnya T02 di A pada 18 Desember untuk ON US tertahan karena T01 sudah memiliki transaksi terbit. Pertahankan aturan ini sampai PIC mengonfirmasi ID transaksi resmi dan kebijakan koreksi.
- File disimpan sebagai nama acak di `storage/app/private/imports`. SHA-256 memeriksa perubahan berkas. Konfirmasi mengulang validasi sumber, izin, cabang, periode dan relasi. Penulisan mesin, snapshot atau transaksi, perubahan status dan audit sukses berada di satu transaksi database. Untuk demo, perubahan batch mengunci baris cabang secara berurutan pada MySQL. Uji beban diperlukan sebelum mempersempit kunci atau menjalankan pengambilan berkala.
- Status `preview` dan `rejected` tidak menambah data operasional. Hanya master serta transaksi berstatus `published` dihitung. `withdrawn` mempertahankan data dan jejak audit. Tarik transaksi terkait sebelum menarik master. Pulihkan master lebih dulu. Pemulihan transaksi ditolak bila periode sudah diisi batch pengganti.

## Database dan integrasi

| Struktur | Dampak |
| --- | --- |
| `users.session_version` | Integer awal 1 untuk pencabutan sesi, kompatibel dengan driver sesi file. |
| `audit_logs` | PK id, FK actor_id nullable ke users, action, subject_type, subject_id, result, created_at. Indeks pelaku/waktu dan aktivitas/waktu. ID objek tetap dapat ditelusuri sesudah cabang bebas relasi dihapus. |
| `import_batches` | Tambahan file_path, file_hash, csv_sheet, row_count, error_count, issues JSON dan indeks status/source. Kolom baru menerima batch lama. |
| `import_batch_branches` | PK gabungan import_batch_id dan branch_id, dua FK dengan pembatasan penghapusan, indeks balik untuk riwayat cabang. Kolom baru `preview_code` berupa VARCHAR(32) nullable untuk kode yang dilihat saat pratinjau. |
| `transactions` | Indeks machine_snapshot_id, channel, local_date. Nominal, FK penempatan dan kunci asal file tetap. |

Kunci unik lama tetap melindungi email, kode cabang, terminal, pasangan mesin/tanggal mulai, referensi batch, kombinasi batch/kanal/baris serta relasi izin Spatie. Kunci baris sumber saja tidak mencegah impor ulang antarbatch. Pemeriksaan periode menutup celah tersebut selama kontrak sumber belum final. FK awal `users.branch_id` memakai `nullOnDelete`, sehingga layanan cabang juga memeriksa pemakai, snapshot dan riwayat sebelum menghapus.

**Untuk Soni.** Desain dashboard, grafik, ekspor dan cetak tidak diubah. Sidebar menandai turunan Pengaturan, topbar menyediakan tautan riwayat jika hanya izin riwayat yang tersedia. CSS modul diimpor sekali dari `app.css`. Halaman baru menggunakan komponen bersama.

**Untuk Adiel.** Kontrak metode `MonitoringData` tetap. Kueri mempertahankan kode cabang sebagai teks, mengikat ID cabang untuk akun terbatas dan memeriksa tanggal transaksi terhadap masa berlaku penempatan. Ringkasan mesin tetap menampilkan penempatan terbaru dalam cakupan dengan aktivitas sepanjang periode. Gunakan Monitoring Transaksi untuk rincian historis saat satu terminal berpindah cabang. Seeder asli tidak berubah.

**Usulan untuk Adiel dan Soni di Status EDC.** Gunakan label “Cabang terakhir dalam periode”, “Merchant terakhir dalam periode” dan “Baris transaksi sepanjang periode”. Tambahkan keterangan “Lokasi mengikuti penempatan terakhir yang sesuai filter. Jumlah baris mencakup seluruh periode sesuai filter, termasuk sebelum perpindahan.” Usulan ini belum diterapkan. Logika perhitungan dan tampilan tim tidak diedit saat review.

**Untuk integrasi sumber.** [Panduan modul impor](../app/Services/Imports/README.md) menjelaskan `ImportSource`, `RowNormalizer`, `ImportValidator`, `TransactionPeriods` dan `BatchWriter`. Adapter ODBC kelak dapat mengirim baris baku melalui validasi yang sama. Belum ada driver, DSN, kredensial, jadwal, asumsi mesin database atau koneksi bank. Impor berulang saat ini menolak tumpang tindih. Sinkronisasi inkremental menunggu kunci sumber dan penanda kemajuan yang disepakati.

## Pengujian awal sebelum review

```powershell
php artisan route:list --except-vendor
php artisan test
npm.cmd run build
git diff --check
git status
```

- 33 rute aplikasi. Seluruh **45 tes dengan 810 asersi** lulus pada SQLite `:memory:`. Saat tes awal, trait bawaan `RefreshDatabase` memanggil `migrate:fresh` secara internal pada SQLite memori kosong. Setelah memeriksa implementasi framework, saya mengganti langkah itu di `tests/TestCase.php` dengan `migrate` dan menjalankan ulang seluruh tes. Pemeriksaan lingkungan tetap aktif sebelum migrasi. Database demo di disk dan MySQL tidak pernah direset.
- Simulasi 18–19 Desember 2026 menghasilkan 3 mesin, 2 bertransaksi, 1 tanpa transaksi, 3 baris, Rp100.000. Cabang A Rp40.000 dan B Rp60.000. Unggah ulang XLSX identik tetap menghasilkan Rp100.000.
- Teruji pula 403, throttle 429, sesi aktif, hash, pergantian peran, Administrator terakhir, kode nol di depan, kesalahan CSV/XLSX, unggahan lintas cabang, integritas berkas, dua pratinjau bersaing, penempatan historis, pemulihan dan audit. Trigger SQLite pengujian memaksa penyimpanan snapshot gagal setelah insert mesin. Semua insert operasional dibatalkan dan status tetap pratinjau.
- Build Vite berhasil. Pemeriksaan Chrome pada render Blade lokal mencakup Pengaturan desktop 1440 piksel serta Impor, Pengaturan dan tambah pengguna pada 390 piksel. Pemeriksaan HTTP lokal mendapat 200 dari `/login`, form memiliki token CSRF dan aset build, dan tamu di `/impor/riwayat` dialihkan ke login.
- `git diff --check` bersih. Perubahan masih berada di working tree `arif`, termasuk file baru yang belum masuk staging. Gunakan `git status --short --untracked-files=all` untuk melihat semuanya.

## Keputusan PIC dan langkah berikutnya

1. Konfirmasi K01 mengenai matriks akses, Administrator satu cabang, pihak yang berwenang menyetujui dan memulihkan batch serta kemungkinan pemisahan pengunggah dari pemberi persetujuan.
2. Minta contoh resmi yang sudah disamarkan, kamus kolom, zona waktu, ID transaksi stabil, batas periode, koreksi, pembatalan dan penanganan baris identik yang sah. Konfirmasi K02 dan K03 termasuk NOMINAL atau AMOUNT, pembulatan dan aturan status transaksi.
3. Koordinasikan K04 dan K05 dengan Adiel mengenai merchant, MID, QRIS dan status koneksi. Sepakati kebijakan retensi unggahan/audit, akses, cadangan, pemulihan dan lingkungan uji yang diizinkan.
4. Uji migrasi dan publikasi serentak pada MySQL lokal khusus tim. Sebelum menghubungkan ODBC, minta kontrak akses baca, sumber yang diizinkan, frekuensi, cara melanjutkan sinkronisasi dan rekonsiliasi. Gunakan data sintetis sampai ada izin untuk tahap berikutnya.

## Daftar berkas untuk ditinjau

Setelah review ada 15 berkas terlacak yang berubah dan 53 berkas baru, semuanya belum di-stage. `git diff --stat` hanya mencakup berkas terlacak dengan 204 baris tambahan dan 48 baris terhapus. Konfigurasi lokal, database, unggahan, dependensi dan aset hasil build diabaikan Git.

Sesi review mengubah lima berkas yang sebelumnya sudah untracked, yaitu `ImportService.php`, `ImportValidator.php`, `Inspection.php`, `ImportWorkflowTest.php` dan `progress-arif.md`. Empat tambahan baru terdiri dari migrasi `preview_code`, `ImportNominalTest.php` dan kedua berkas di `docs/review/`.

| Direktori | Diubah | Baru |
| --- | --- | --- |
| `./` | `README.md` | — |
| `app/Http/Controllers/` | — | `ImportController.php` |
| `app/Http/Controllers/Auth/` | `SessionController.php` | — |
| `app/Http/Controllers/Settings/` | — | `AuditController.php`, `BranchController.php`, `UserController.php` |
| `app/Http/Middleware/` | `EnsureActive.php` | `EnsureBranchAccess.php`, `EnsureGlobalAdministrator.php` |
| `app/Http/Requests/` | — | `LoginRequest.php`, `UploadImportRequest.php` |
| `app/Http/Requests/Settings/` | — | `BranchRequest.php`, `FilterUsersRequest.php`, `PasswordRequest.php`, `SettingsRequest.php`, `StatusRequest.php`, `UserRequest.php` |
| `app/Models/` | — | `Branch.php` |
| `app/Providers/` | `AppServiceProvider.php` | — |
| `app/Services/` | — | `AuditLog.php`, `SettingsService.php` |
| `app/Services/Imports/` | `README.md` | `BatchAccess.php`, `BatchWriter.php`, `ImportService.php`, `ImportSource.php`, `ImportValidator.php`, `Inspection.php`, `RowNormalizer.php`, `SpreadsheetSource.php`, `TransactionPeriods.php` |
| `app/Services/Monitoring/` | `MonitoringData.php` | — |
| `config/` | — | `imports.php` |
| `database/migrations/` | — | `2026_12_22_000001_add_session_version_and_audit_logs.php`, `2026_12_22_000002_extend_import_batches.php`, `2026_12_22_000003_add_preview_code_to_import_batch_branches.php` |
| `docs/` | — | `progress-arif.md` |
| `docs/review/` | — | `DecimalRenderingTest.php`, `nominal-pecahan.md` |
| `resources/css/` | `app.css` | — |
| `resources/css/pages/` | — | `administration.css` |
| `resources/views/components/` | `sidebar.blade.php`, `topbar.blade.php` | `feedback.blade.php` |
| `resources/views/pages/auth/` | `login.blade.php` | — |
| `resources/views/pages/impor/` | `index.blade.php` | `history.blade.php`, `show.blade.php`, `status.blade.php` |
| `resources/views/pages/pengaturan/` | `index.blade.php` | `aktivitas.blade.php`, `branch.blade.php`, `branches.blade.php`, `nav.blade.php`, `password.blade.php`, `user.blade.php` |
| `routes/` | `console.php`, `web.php` | `imports.php`, `settings.php` |
| `tests/` | `TestCase.php` | — |
| `tests/Feature/` | — | `ImportNominalTest.php`, `ImportViewTest.php`, `ImportWorkflowTest.php`, `SessionAuditTest.php`, `SettingsTest.php`, `SpreadsheetSourceTest.php`, `WorkbookImportTest.php` |
