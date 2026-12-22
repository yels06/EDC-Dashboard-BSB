# Progres dan rencana kerja Soni

**EDC Dashboard BSB · 22 Desember 2026 · Panduan PowerShell**

[Repository tim](https://github.com/yels06/EDC-Dashboard-BSB) · Akun Soni `makraev06` · Branch `feature/dashboard-report` · Tujuan pull request `develop`

**Status awal.** Pada arsip yang diterima, `main` dan `origin/main` menunjuk ke `ec5e111`. Belum ada referensi `develop` di arsip. Cek ulang di GitHub melalui `git fetch origin`. File ini ada di paket S03 yang sudah memuat navigasi dan tes perbandingan angka. Bila sedang membaca dari dalam proyek yang sudah diperbarui, lewati langkah pemasangan patch.

**Batas pemeriksaan.** Pengujian menggunakan data sintetis dan SQLite. Hak push, status branch terbaru di GitHub dan instalasi komputer anggota lain masih perlu dikonfirmasi.

## 1. Mulai dari branch GitHub

### 1.1 Periksa repo dan akun

Buka terminal PowerShell di VS Code. Gunakan perintah berikut dari folder proyek yang sudah memiliki commit awal.

```powershell
Set-Location 'C:\xampp\htdocs\edc-dashboard-bsb'
git status --short --branch
git log -1 --oneline
git remote -v
git fetch origin
git branch -a
git ls-remote --heads origin
```

- Pastikan `origin` mengarah ke `yels06/EDC-Dashboard-BSB`. Jika fetch gagal, perbaiki akses dahulu. Hasil kosong hanya berarti tidak ada branch bila perintah berhasil.
- Jika muncul 403, terima undangan dengan akun `makraev06` dan pastikan ada akses tulis. Untuk memilih akun khusus repo ini, jalankan `git remote set-url origin https://makraev06@github.com/yels06/EDC-Dashboard-BSB.git`. Ulangi fetch.
- Jika ada perubahan lokal, cek `git diff` dan `git diff --cached`. Simpan pekerjaan yang diperlukan sebelum berpindah branch. Jangan menghapus perubahan teman.
- Sebelum push pertama, pastikan repo privat dan periksa `git ls-files`. Hindari .env, database lokal, berkas bank, HTML lama dengan data asli, hasil unduhan dan kredensial. Hanya .env.example yang dibagikan.

### 1.2 Pilih satu titik awal

| Hasil pemeriksaan | Langkah |
|---|---|
| Ada `origin/develop` berisi starter | Langsung ke 1.3. |
| Baru ada `origin/main` berisi starter | Bila tim menyetujui pembuatan develop dan branch itu belum ada, jalankan `git branch develop origin/main` lalu `git push -u origin develop`. Jika develop lokal sudah ada, periksa isinya dahulu. |
| Remote masih kosong dan starter sudah di-commit di main lokal | Jalankan `git push -u origin main`. Setelah berhasil, buat develop dari origin/main seperti baris di atas. |
| Remote sudah berisi riwayat berbeda atau muncul `non-fast-forward` | Hentikan push. Jalankan `git fetch origin` dan `git log --oneline --graph --decorate --all -15`. Sepakati dasar branch dengan pemilik repo. Hindari force push. |

Pastikan `git ls-tree --name-only origin/develop` menampilkan `artisan`, `app`, `resources`, `routes`, `composer.json` dan `package.json`.

### 1.3 Buat atau buka branch Soni

Pilih **satu** perintah sesuai kondisi. Jalankan `git fetch origin` lebih dahulu.

| Kondisi | Perintah |
|---|---|
| Branch Soni belum ada | `git switch --no-track -c feature/dashboard-report origin/develop` |
| Sudah ada di GitHub saja | `git switch --track origin/feature/dashboard-report` |
| Sudah ada di laptop | `git switch feature/dashboard-report` |

Jika branch Soni sudah ada, periksa `git status -sb` dan sinkronkan dengan `git pull --ff-only` bila sudah terhubung ke remote branch Soni. Pastikan `git branch --show-current` menghasilkan `feature/dashboard-report` sebelum memasang pembaruan. Untuk mengambil perubahan tim berikutnya, gunakan `git fetch origin` dan `git merge origin/develop` saat folder kerja bersih.

## 2. Pasang pembaruan navigasi

Pakai satu cara saja untuk pemasangan. Di repo Git yang sudah berjalan, gunakan patch dalam bagian 2.1. Salinan source lengkap sudah memuat S03 dan dapat dibuka di folder terpisah. Untuk menjalankan salinan baru, gunakan panduan instalasi di README.md. Jangan salin seluruh folder ke atas repo tim.

### 2.1 Pasang patch dari Downloads

Pastikan branch aktif adalah `feature/dashboard-report`, folder kerja bersih dan file `Soni_EDC_S03.patch` ada di Downloads. Patch ini sudah mencakup isi pembaruan awal, perbaikan panduan dan tes S03. Tidak perlu memasang patch lama dari dalam ZIP.

```powershell
$patch = Join-Path $HOME 'Downloads\Soni_EDC_S03.patch'
if (-not (Test-Path -LiteralPath $patch)) { throw 'Periksa lokasi file patch.' }
if ((git branch --show-current) -ne 'feature/dashboard-report') { throw 'Cek branch Soni.' }
if (git status --porcelain) { throw 'Periksa dan simpan perubahan lokal dahulu.' }
git apply --check --index "$patch"
if ($LASTEXITCODE -ne 0) { throw 'Patch tidak cocok. Cek apakah update sudah pernah dipasang.' }
git apply --index "$patch"
if ($LASTEXITCODE -ne 0) { throw 'Gagal memasang patch.' }
git diff --cached --stat
git diff --cached --check
```

Hasil yang diharapkan adalah lima file tampilan, panduan ini dan `tests/Feature/DashboardReportTest.php`. Jika ada konflik, cek `git status -sb` dan `git diff` lalu cocokkan perubahan dengan Dea. Jika patch lama sudah dipasang, cukup bandingkan panduan dan tes baru dari salinan source dengan folder kerja. Jangan menimpa pekerjaan teman.

### 2.2 Bangun aset tampilan

Jika server Vite sedang berjalan, hentikan dengan Ctrl+C di terminalnya sebelum menguji build. Jalankan pada folder utama.

```powershell
if (-not (Test-Path .\node_modules\.bin\vite.cmd)) {
    npm.cmd ci --no-audit --no-fund
    if ($LASTEXITCODE -ne 0) { throw 'Periksa instalasi npm.' }
}
npm.cmd run build
```

Untuk pengembangan CSS dan JavaScript selanjutnya, jalankan `npm.cmd run dev` di terminal kedua. Jika npm bermasalah, salinan source S03 memuat `public/build` yang cocok dengan commit dasar dan patch ini. Pakai hanya jika aset tim belum berubah dan server Vite tidak aktif. Jangan commit hasil build.

### 2.3 Jalankan dan cek

Jika sebelumnya `php setup.php --demo` terhenti di npm, cek `php artisan migrate:status`. Hanya untuk database demo SQLite yang belum diinisialisasi, jalankan `php artisan migrate --seed` sekali. Simpan password yang muncul di terminal. Jika akun sudah ada dan lupa kata sandi demo, gunakan `php artisan demo:password Administrator`. Hindari membuat ulang database yang sudah berisi pekerjaan tim.

```powershell
php artisan config:clear
php artisan view:clear
php artisan test
php artisan serve
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Jika server sudah berjalan, cukup muat ulang halaman. Untuk instalasi baru, gunakan petunjuk lengkap di README.md. Pilih MySQL untuk integrasi tim atau SQLite untuk demo lokal.

## 3. Progres yang sudah bisa didemokan

Status berikut mengacu pada kode dan uji lokal. Tanda centang berarti perilakunya sudah tersedia pada contoh sintetis. Penutupan tugas tim tetap memerlukan bukti, tinjauan, serta penggabungan ke develop.

- [x] Laravel 13, PHP 8.4, Blade, Tailwind CSS 4, Vite, Chart.js, Lucide, Spatie Permission dan PhpSpreadsheet. Starter pernah diuji dengan MySQL 8.4 dan SQLite.
- [x] Migrasi akun, role, izin, cabang, mesin, versi data mesin, transaksi dan batch impor. Seeder demo bisa diulang tanpa menduplikasi contoh.
- [x] Login, logout, penolakan akun nonaktif, pembatasan cabang dan pemeriksaan akses di server. Sidebar dan topbar berada di komponen terpisah.
- [x] Dashboard berisi lima kartu, grafik nominal harian, komposisi kanal, transaksi terbaru dan waktu muat batch yang cocok dengan filter.
- [x] Monitoring Transaksi, aktivitas mesin, dan daftar terminal merchant. Mesin tanpa transaksi tetap muncul.
- [x] Laporan harian terfilter, ekspor CSV/XLSX rekap dan halaman cetak Administrator.
- [x] Pembaruan Soni untuk transisi halaman, indikator jaringan lambat, skeleton grafik dan pesan saat grafik gagal.
- [ ] Verifikasi push awal, ketersediaan develop, dan instalasi oleh rekan dari clone GitHub.
- [ ] Pembaca file XLSX/CSV, validasi, konfirmasi serta riwayat batch nyata. Halaman impor baru menjelaskan format.
- [ ] Pengaturan akun yang dapat disunting, log lengkap, sumber QRIS resmi, rekap mesin/cabang, ekspor detail, dan pengujian penerimaan.

### Empat role, tujuh menu

| Role | Sesudah login | Menu dan tindakan |
|---|---|---|
| Administrator | Dashboard | 7 menu, termasuk Pengaturan. Bisa membuka halaman impor, ekspor rekap dan cetak. |
| Operasional | Dashboard | 6 menu kecuali Pengaturan. Impor, ekspor dan cetak belum diizinkan. |
| Monitoring | Dashboard | Dashboard, Monitoring Transaksi, QRIS, Status EDC. |
| Viewer | Laporan | Hanya membaca dan memfilter Laporan. |

Pengaturan saat ini memperlihatkan matriks awal. QRIS belum menyumbang angka. Nama merchant belum menjadi identitas unik. Aktivitas mesin hanya ditentukan dari baris transaksi pada periode terpilih. Jangan menyimpulkan status online atau keberhasilan transaksi dari jumlah baris.

### Kontrak kerja untuk S02

Contoh permintaan di browser setelah login adalah `/dashboard?start=2026-12-18&end=2026-12-19&branch=A`. Gunakan nama filter yang sama di Laporan. Tanggal awal dan akhir bersifat inklusif. Abaikan parameter branch untuk semua cabang yang diizinkan, dan parameter channel untuk seluruh kanal. Pencarian `q` dipakai di halaman rincian. Data dikirim ke view Blade. Berikut cuplikan nilai `$summary` yang diharapkan untuk Cabang A.

```json
{
  "population": 2,
  "active": 1,
  "inactive": 1,
  "qty": 2,
  "total": 40000,
  "daily": [{"day": "2026-12-18", "qty": 2, "total": 40000}]
}
```

Nilai nominal dari MySQL dapat berbentuk string desimal. Bandingkan nilai angkanya. Untuk kesepakatan tim, tinjau juga `byChannel` dan `lastImport` pada `MonitoringData.php`. Saat ini `lastImport` memakai batch transaksi yang cocok dengan filter. Putuskan bersama Carlos apakah dashboard perlu menampilkan waktu impor global saat hasil kosong.

## 4. Urutan kerja Soni setelah setup

Estimasi dari Checklist GitHub EDC v2 berjumlah **41 jam fokus** selama empat minggu. Angka tersebut merupakan alokasi awal, bukan jam yang masih tersisa. Catat waktu aktual untuk menghitung ulang beban.

| ID dan waktu | Kondisi dan target berikutnya | Prasyarat | Peninjau |
|---|---|---|---|
| S01 · M1 · 5 jam | Fondasi siap lokal. Pastikan repo privat, develop tersedia, lalu minta Dea mencoba clone dan login dari komputer lain. | Bisa dimulai | Dea |
| S02 · M1 · 5 jam | Contoh data dan filter sudah ada. Minta tim menyepakati struktur rekap, nama rute dan batas cabang. | S01 | Dea |
| S03 · M2 · 6 jam | Dashboard demo tersedia. Tinjau transisi, angka per hari dan kanal, kondisi kosong serta arti waktu impor terakhir. | S02, D02, AD01 | Adiell |
| S04 · M2 · 4 jam | Rekap harian ada. Tambahkan rekap per mesin dan per cabang. Siapkan versi cetak seluruh hasil untuk Dea. | S02, D02 | Adiell |
| S05 · M3 · 5 jam | XLSX harian ada. Tambahkan rincian dan rekap baru dari filter yang sama. Uji kode 0007 tetap teks dan nominal tetap angka. | S04, AD05, AR03 | Carlos |
| S06 · M3 · 6 jam | Integrasikan pengimpor, rekap, grafik, ekspor dan log. Ganti tanggal demo tetap dengan periode data yang disepakati. Verifikasi setelah login ulang. | C05, AD05, S03, S04 | Carlos |
| S07 · M4 · 5 jam | Pimpin uji penerimaan. Catat hasil aktual, bukti, pemilik kendala, dan hasil uji ulang. | S05, S06, AD06, D06 | Arif |
| S08 · M4 · 5 jam | Gabungkan panduan modul dan daftar perubahan. Uji clone bersih, catat batas demo dan siapkan versi untuk disetujui tim. | S07 | Arif |

### Tiga pekerjaan terdekat

1. **S01 dan S02.** Pastikan anggota bisa mengambil starter dari develop. Kirim kontrak contoh Cabang A kepada tim dan minta mereka mencocokkan hasilnya.
2. **S03.** Pasang patch di branch Soni. Minta Dea mengecek layout dan Adiell mengecek kesesuaian angka terhadap halaman transaksi. Buat PR kecil sebelum menambah fitur laporan.
3. **S04.** Sesudah PR pertama digabung, ambil develop terbaru. Buat branch baru `feat/S04-rekap-mesin-cabang` dari origin/develop. Tambahkan satu tabel per mesin dan satu per cabang. Gunakan pembatasan cabang dan filter dari layanan yang sama, termasuk saat mencetak.

**Target penerimaan S04.** Dua hari contoh harus menghasilkan T01 senilai Rp40.000, T02 senilai Rp0, dan T03 senilai Rp60.000. Rekap cabang A dan B masing-masing Rp40.000 dan Rp60.000. Hasil penjumlahan tiap tabel harus sama dengan rekap harian Rp100.000. Akun terbatas ke cabang A tidak boleh melihat data B.

### Peta file yang perlu dibuka Soni

| Bagian | Lokasi di repo |
|---|---|
| Rute dan izin | `routes/web.php`, `config/menu.php`, `config/access.php` |
| Filter dan kueri bersama Adiell | `app/Http/Requests/PeriodRequest.php`, `app/Services/Monitoring/MonitoringData.php` |
| Dashboard | `app/Http/Controllers/MonitoringController.php`, `resources/views/pages/dashboard/index.blade.php`, `resources/js/pages/dashboard.js` |
| Komponen angka | `resources/views/components/stats.blade.php`, `resources/views/components/daily-table.blade.php` |
| Laporan dan cetak | `resources/views/pages/laporan/index.blade.php`, `resources/views/pages/laporan/cetak.blade.php` |
| Ekspor | `app/Http/Controllers/ReportController.php` dan `app/Services/Reports/DailyReport.php` |
| Bukti dan tes | `database/seeders/DemoSeeder.php`, `tests/Feature/MonitoringTest.php` dan `tests/Feature/RoleTest.php` |

### Koordinasi yang masih diperlukan

- **Carlos** menyepakati kontrak batch, versi master dan waktu publikasi sebelum S06.
- **Dea** meninjau CSS global, komponen Blade dan cetak laporan panjang.
- **Adiell** memeriksa agregasi kanal, populasi terminal, CSV detail dan semua filter.
- **Arif** meninjau izin per tindakan, cabang, akun nonaktif dan catatan aktivitas.
- **Soni** membawa K06 ke pembimbing untuk keputusan server, akses file, retensi, backup, pemulihan dan penerima demo. Bahas K07 dengan tim untuk menyepakati kapasitas dan prioritas mingguan.

Simpan keputusan K01–K05 yang menyangkut izin, format file, arti kode transaksi, merchant, QRIS dan koneksi mesin bersama pemilik modul. Akses data asli dan penggunaan operasional menunggu arahan pembimbing.

## 5. Tampilan loading dan cara mengujinya

Perubahan ini memakai navigasi asli Laravel Blade. Saat halaman baru diterima, hanya konten utama yang masuk dengan perubahan opasitas dan pergeseran 3 piksel selama 160 ms. Sidebar dan topbar tidak ikut dianimasikan. Tidak ada salinan visual halaman lama yang dibawa ke halaman berikutnya. Tidak ada permintaan data tambahan atau waktu tunggu minimum.

| Bagian | Perilaku |
|---|---|
| Menu, Impor, Lihat semua, pagination, Terapkan dan Reset | Halaman lama tetap terlihat. Setelah 160 ms muncul garis progres. Jika masih menunggu, label menjelaskan aktivitas. |
| Grafik dashboard | Saat modul grafik belum siap setelah 180 ms, tampil skeleton di area grafik. Nilai kartu tetap bisa dibaca. Jika modul gagal, muncul pesan dan skeleton berhenti. |
| Unduhan, tab baru, tautan halaman yang sama dengan tanda pagar | Tidak menyalakan indikator navigasi. |
| Pembatalan, Back dan layar kecil | Escape dan pemulihan halaman membersihkan indikator. Menu seluler ditutup saat berpindah. Batas 15 detik mematikan indikator tanpa membatalkan permintaan server. |
| Pengurangan gerakan | Animasi transisi dan shimmer dinonaktifkan saat pengguna memilih reduced motion. Teks status tetap tersedia. |

**Lima file tampilan.** `resources/views/layouts/app.blade.php` menyediakan indikator dan status pembaca layar. `resources/js/app.js` memanggil `resources/js/navigation.js` untuk menanggapi klik, filter dan pemuatan grafik. `resources/css/app.css` memuat `resources/css/pages/navigation.css`. Koordinasikan perubahan global ini dengan Dea.

### Checklist pengujian di laptop Soni

| Skenario | Hasil yang harus terlihat |
|---|---|
| 18 Des 2026 | 2 baris T01 dan total Rp40.000. |
| 19 Des 2026 | 1 baris T03 dan total Rp60.000. |
| 18–19 Des 2026 | 3 baris, 3 mesin, 2 bertransaksi, 1 tanpa transaksi, total Rp100.000. |
| OFF US atau rentang terbalik | OFF US menampilkan hasil kosong pada data contoh. Tanggal akhir sebelum awal memunculkan validasi. |
| Administrator memilih Cabang A di Laporan | CSV dan XLSX berisi satu rekap tanggal 18, dua transaksi dan Rp40.000. Indikator tidak tertinggal setelah unduhan. |
| Viewer membuka Pengaturan | Hanya Laporan di sidebar. URL /pengaturan menghasilkan 403. |

- [ ] Jalankan `php artisan test`. Pada salinan kerja yang diuji, 17 tes lulus dengan 287 pemeriksaan, termasuk enam skenario di DashboardReportTest. Tes Laravel memakai SQLite dalam memori.
- [ ] Ulangi alur Dashboard → Monitoring Transaksi → Laporan → Back. Pada koneksi cepat, pastikan tidak ada layar kosong buatan atau jeda paksa.
- [ ] Buka DevTools → Network, aktifkan Disable cache dan pilih Slow 3G atau profil lambat yang tersedia. Terapkan filter dan muat Dashboard. Perhatikan indikator dan skeleton, lalu kembalikan ke No throttling.
- [ ] Coba lebar layar 390, 768 dan 1366 piksel. Uji ikon menu, keyboard, Escape, filter, unduh, dan pengaturan reduksi gerakan.
- [ ] Simpan tangkapan layar dengan data sintetis saja. Jangan sertakan terminal yang menampilkan password.

**Hasil lokal S03.** Build Vite berhasil. Tes menggunakan PHP 8.4 dan SQLite dalam memori. Di Chromium, pengujian mencakup login Administrator dengan akun sintetis, total Dashboard, indikator saat membuka rincian, filter Cabang A di Laporan, unduhan CSV, skeleton saat modul grafik terlambat dan pengecekan lebar konten pada 390, 768 dan 1366 piksel. Ulangi alur lain pada checklist sebelum meminta persetujuan tim.

## 6. Commit, push dan pull request

Jalankan dari branch `feature/dashboard-report` setelah pemeriksaan di atas. Bila memakai patch dari bagian 2, ketujuh file sudah berada di staging. Periksa kembali agar tidak ada perubahan lain yang ikut terkirim.

```powershell
git status -sb
git diff --cached --name-only
git diff --cached --check
git commit -m "feat(S03): perhalus navigasi dan loading grafik dashboard"
git push -u origin feature/dashboard-report
```

Buka [perbandingan branch di GitHub](https://github.com/yels06/EDC-Dashboard-BSB/compare/develop...feature/dashboard-report). Pilih base `develop` dan compare `feature/dashboard-report`. Buat pull request dan minta Adiell meninjau angka serta Dea memeriksa tampilan. Jika develop belum tersedia, selesaikan bagian 1 dahulu.

### Teks pull request yang bisa disalin

```markdown
## S03 · Perpindahan halaman dan loading Dashboard

Menambahkan transisi konten, indikator saat respons lambat dan skeleton grafik.
Perubahan mencakup layout bersama dan aset Vite. Tidak ada migrasi baru.

## Cara menguji

1. Buka Dashboard dengan akun Administrator, lalu pindah ke Laporan.
2. Terapkan Cabang A pada 18–19 Desember 2026. Harapan total Rp40.000.
3. Unduh rekap, tekan Back, lalu coba navigasi saat koneksi diperlambat.
4. Ulangi sebagai Viewer. Pastikan hanya Laporan yang tersedia.

## Bukti sebelum digabung

- Hasil uji lokal dan build —
- Hasil browser dan tangkapan layar sintetis —
- Kendala serta hasil uji ulang —
- Peninjau tampilan Dea dan peninjau data Adiell —
```

Setelah PR disetujui dan digabung, jalankan `git fetch origin` lalu buat branch S04 dari `origin/develop`. Pertahankan main untuk versi demo yang sudah disepakati. Jangan menandai seluruh S03 selesai hanya karena pembaruan navigasi telah digabung.
