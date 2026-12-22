# Penyesuaian Struktur Data Asli Excel

Dokumen ini merangkum pemetaan struktur kolom dan temuan kualitas data dari dua berkas Excel sumber (**Master Mesin** dan **Transaksi**) ke skema Laravel `bsb-echannel`.

> **Keamanan data:** Tidak ada nama merchant, alamat, nomor rekening, maupun baris transaksi asli bank yang disimpan di dokumen, seeder, pengujian, atau Git. Semua contoh di bawah menggunakan nilai sintetis atau aturan struktural.

## 1. Workbook Master Mesin

Sheet yang dipakai: `EDC` (105 baris) dan `MINI ATM` (56 baris), gabungan di `DATA MESIN EDC DAN MINI ATM` (161 baris).
Header berada pada **baris 2** (baris 1 merupakan judul gabungan `A1:I1`).

| Kolom Excel | Kolom DB saat ini | Aturan normalisasi |
|---|---|---|
| `NO` | — | Nomor urut sumber, tidak dijadikan primary key |
| `KANTOR` | `branches.code` | Simpan sebagai **string**; gunakan ini sebagai kode cabang (bukan prefix rekening `AC`) |
| `TGL_AKTIF` | `machine_snapshots.effective_from` | Format sumber `DD/MM/YYYY`, konversi ke `Y-m-d` |
| `ID_EDC` | `machines.terminal_code` | Simpan sebagai **string** (kunci unik mesin lintas sheet) |
| `STS` | `machine_snapshots.admin_status` | Nilai contoh `A` (aktif administrasi) |
| `MERCHANT` | `machine_snapshots.merchant_name` | Jangan dipakai sebagai ID unik karena bisa berbeda tipis dengan `VXNAME` |
| `ALAMAT` | *(belum ada di migrasi)* | Opsional — sepakati dengan Arif sebelum menambah kolom `address` |
| `APP` | *(belum ada di migrasi)* | Nilai contoh `S`, `D`, `W`, `E` — sepakati dengan Arif/Adiel |
| `AC` | *(belum ada di migrasi)* | Nomor rekening; **data sensitif** — tunggu keputusan pembimbing sebelum disimpan |

### Temuan penting Master
- Terdapat beberapa terminal di mana prefix kolom `AC` berbeda dari `KANTOR` (misalnya `KANTOR` `141` / `154` / `999`). Oleh karena itu **selalu gunakan `KANTOR` / `VXBRCH` untuk kode cabang**.
- Terdapat terminal tester internal (termasuk kode kantor `999`). Sepakati dengan pembimbing apakah mesin tester tetap masuk populasi aktif atau diberi flag khusus.

## 2. Workbook Transaksi

Sheet yang dipakai: `ON US` (94 baris), `OFF US` (8 baris), dan `MINI ATM` (263 baris) — total **365 baris** untuk periode contoh 18–20 Desember 2026.
Header berada pada **baris 1** (`A1:M1`).

| Kolom Excel | Kolom DB saat ini | Aturan normalisasi |
|---|---|---|
| `LOCAL_DATE` | `transactions.local_date` | Format sumber `D-MMM-YY`, konversi ke `Y-m-d` |
| `LOCAL_TIME` | `transactions.local_time` | **Left-pad 6 digit** (`85435` → `08:54:35`, `63640` → `06:36:40`) lalu format `HH:MM:SS` |
| `VXEDCC` | relasi ke `machines.terminal_code` | Simpan sebagai **string**; **kunci join utama ke Master** |
| `VXNAME` | — | Bisa berbeda dari `MERCHANT` di Master (contoh trailing digits); bukan kunci relasi |
| `VXBRCH` | validasi terhadap `branches.code` | Simpan sebagai **string** |
| `VXACS2`, `VXACS1` | *(belum ada di migrasi)* | Nomor rekening; **tunggu persetujuan pembimbing** sebelum disimpan |
| `ISSUER`, `ISS` | *(belum ada di migrasi)* | Kode issuer; opsional jika diperlukan analisis kartu |
| `AMOUNT` | `transactions.amount` | Desimal `(20, 2)` |
| `NOMINAL` | `transactions.nominal` | Desimal `(20, 2)` (sementara dipakai untuk total rekap hingga K03) |
| `RESPCODE` | `transactions.respcode` | Simpan sebagai **string** |
| `PCODE` | `transactions.pcode` | Simpan sebagai **string** |

### Temuan penting Transaksi (menunggu keputusan K03)
1. **Baris bernominal `0` pada `MINI ATM`:** Baris dengan `PCODE = 301000` bernominal `0` (indikasi *inquiry* / cek saldo). Aplikasi kini mendeteksi dan menampilkan catatan jumlah baris bernominal Rp0 di Dashboard, Laporan, dan Cetak.
2. **Potensi pasangan ganda `MINI ATM`:** Pasangan kode `311000` + `471000` serta `321000` + `401000` muncul pada terminal, detik, dan nominal yang sama. Aplikasi kini menghitung dan memberi catatan **baris MINI ATM berpotensi berpasangan** di Dashboard, Laporan, dan Cetak agar total tidak disalahartikan sebelum K03 diputuskan.
3. **Rentang tanggal default:** `PeriodRequest` tetap memakai default `2026-12-18` s.d. `2026-12-19` agar selaras dengan data sintetis dan tes otomatis AD02. Pada **S06** (setelah pengimpor Arif selesai), ubah default periode secara dinamis mengikuti rentang batch `published` terbaru.
4. **Nominal kecil (Rp1):** Ada baris `OFF US` bernilai `1`; pastikan parser tidak menolak nominal positif kecil.

## 3. Penyesuaian yang sudah selesai di bagian Soni (S04 & S05)

- **S04:** Tabel **Rekap per cabang** (`branch-table.blade.php`) dan **Rekap per mesin** (`machine-table.blade.php`) ditambahkan ke halaman **Laporan** dan **Cetak** (A4 landscape), seluruhnya memakai kueri terpusat `MonitoringData` sehingga pembatasan cabang dan total selalu rekonsiliasi.
- **S05:** Ekspor **XLSX** kini berisi 4 sheet: `Rekap harian` (tetap di sheet 1 agar kompatibel), `Rekap cabang`, `Rekap mesin`, dan `Detail transaksi`. Kode terminal, kode cabang, `PCODE`, `RESPCODE`, dan `Jam` (`HH:MM:SS`) ditulis eksplisit sebagai **teks** (`TYPE_STRING`), sedangkan jumlah & nominal ditulis sebagai **angka** (`TYPE_NUMERIC`).
- **CSV:** Mendukung `?type=harian` (default), `cabang`, `mesin`, dan `detail`, lengkap dengan sanitasi formula CSV dan format waktu `HH:MM:SS`.
- **Kualitas data UI:** Dashboard, Laporan, dan Cetak menampilkan catatan otomatis apabila terdapat baris bernominal Rp0 atau baris `MINI ATM` berpotensi berpasangan. `transaction-table.blade.php` menampilkan `PCODE`/`RC` bila tersedia dan memformat ulang jam `HH:MM:SS`.

## 4. Langkah lanjutan sampai selesai (koordinasi tim)

1. **S03/S04/S05 PR (Soni):** Uji browser 4 role + Slow 3G + unduhan CSV/XLSX + cetak PDF, lalu ajukan PR ke `develop`.
2. **Database & Impor (Arif — C02–C08):** Buat migrasi tambahan bila `alamat`/`app`/`issuer` disetujui, bangun pengimpor XLSX/CSV sesuai tabel pemetaan di atas (`LOCAL_TIME` left-pad, `VXEDCC` sebagai string, header baris 2 untuk master), simpan file di `storage/app/private/`.
3. **Detail & QRIS (Adiel — AD03–AD08):** Konfirmasi aturan K03 (`PCODE=301000` & pasangan `311000`/`471000`, `321000`/`401000`), filter mesin tester, dan sumber QRIS (K04/K05).
4. **S06 (Soni):** Sambungkan pengimpor → `published` → Dashboard → Laporan → Ekspor → Cetak, dan ubah periode default `PeriodRequest` agar dinamis mengikuti data `published`.
5. **S07–S08 (Soni + tim):** Jalankan UAT end-to-end dengan data uji, uji clone bersih di komputer lain, lalu merge `develop` ke `main`.
