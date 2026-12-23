# Nominal pecahan pada dashboard, transaksi, laporan dan cetak

**Usulan untuk Soni dan Adiel · Branch `arif` · Data sintetis**

Pada 20 dan 21 Desember 2026, dua transaksi masing-masing Rp10.000,25 tampil sebagai Rp10.000 per hari. Total yang terlihat adalah **Rp20.001**. Pembaca yang menjumlahkan dua baris tersebut mendapat Rp20.000, selisih Rp1. Nilai total yang diterima Blade adalah Rp20.000,50.

## Hasil sebelum perubahan tampilan

Saya menjalankan [DecimalRenderingTest.php](DecimalRenderingTest.php) secara terpisah menggunakan PHP 8.4 dan SQLite `:memory:`. Hasilnya **8 kasus gagal dari 8 kasus, 51 asersi, kode keluar 1**. Kedelapan respons HTTP berstatus 200. Seluruh kegagalan terjadi saat membandingkan teks rupiah yang terlihat di HTML dengan nilai pecahan yang diharapkan.

| Skenario | Tanggal atau rekap | Nilai dari kueri | HTML saat ini | Tampilan yang diusulkan |
| --- | --- | ---: | ---: | ---: |
| A | 20 Desember | 12000.25 | Rp12.000 | Rp12.000,25 |
| A | 21 Desember | 7000.50 | Rp7.001 | Rp7.000,50 |
| A | Total | 19000.75 | Rp19.001 | Rp19.000,75 |
| B | 20 Desember | 10000.25 | Rp10.000 | Rp10.000,25 |
| B | 21 Desember | 10000.25 | Rp10.000 | Rp10.000,25 |
| B | Total | 20000.50 | Rp20.001 | Rp20.000,50 |

Keempat halaman menghasilkan angka yang sama pada tabel di atas. Pengujian memeriksa lokasi berikut.

| Halaman | Nilai yang diperiksa |
| --- | --- |
| `/dashboard` | Nominal dua transaksi terbaru dan kartu Total nominal |
| `/transaksi` | Nominal per baris dan total di atas tabel |
| `/laporan` | Rekap per hari dan baris Total |
| `/laporan/cetak` | Rekap per hari dan baris Total pada HTML cetak |

Setiap kasus memiliki satu transaksi per hari. Tes membaca tanggal pada setiap baris agar perbedaan urutan tabel tidak memengaruhi perbandingan. Nilai harian dan total di `summary` sesuai harapan pada keempat halaman. Nilai harian dalam atribut `data-series` grafik dashboard juga sesuai. Tes ini memeriksa HTML dari server. Interaksi grafik di browser, keluaran PDF dan perilaku MySQL berada di luar cakupannya.

## Cara mereproduksi

Dari direktori proyek di PowerShell, gunakan perintah berikut di terminal tersendiri yang sudah memiliki dependensi Composer.

```powershell
$env:DB_CONNECTION='sqlite'
$env:DB_DATABASE=':memory:'
php artisan test docs/review/DecimalRenderingTest.php
```

Metode `test_rupiah_per_day_and_total_keep_cents` menjalankan dua skenario secara terpisah pada masing-masing halaman. Setiap kasus memakai akun Administrator dari seeder dan menambahkan satu batch transaksi sintetis `published` untuk penempatan T01 di cabang A. Ada satu transaksi ON US pada masing-masing tanggal. Filter yang sama diterapkan pada setiap permintaan.

```text
?start=2026-12-20&end=2026-12-21&branch=A&channel=ON+US&q=T01
```

Tes menggunakan `Tests\TestCase` dengan pemeriksaan SQLite dalam memori. Data disiapkan langsung pada tabel pengujian untuk memisahkan pemeriksaan tampilan dari alur impor. Tidak diperlukan unggahan atau perubahan pada database demo. Lokasi `docs/review/` berada di luar cakupan otomatis `tests/Feature/` pada `phpunit.xml`.

## Usulan perubahan minimal

Lima pemanggilan `number_format(..., 0, ',', '.')` membulatkan setiap nilai secara terpisah. Usulannya adalah memakai satu fungsi pemformat rupiah bersama untuk kelima lokasi berikut, setelah pemilik modul menyetujui formatnya.

| Pemilik yang meninjau | Lokasi | Nilai |
| --- | --- | --- |
| Soni | [stats.blade.php](../../resources/views/components/stats.blade.php#L7) | Total dashboard |
| Soni dan Adiel | [transaction-table.blade.php](../../resources/views/components/transaction-table.blade.php#L10) | Nominal per transaksi pada dua halaman |
| Adiel | [transaksi/index.blade.php](../../resources/views/pages/transaksi/index.blade.php#L7) | Total transaksi |
| Soni | [daily-table.blade.php](../../resources/views/components/daily-table.blade.php#L7) | Rekap harian dan total di baris 7 dan 12, termasuk cetak |

1. Pertahankan format rupiah bulat seperti `Rp0` dan `Rp100.000`. Untuk nominal yang memiliki pecahan, tampilkan dua angka setelah koma, termasuk nol terakhir seperti `Rp7.000,50`. Fungsi bersama dapat mengembalikan teks lengkap beserta awalan `Rp`.
2. Pertahankan nilai `DECIMAL` dari MySQL sebagai teks saat memisahkan bagian bulat dan pecahan serta mengelompokkan ribuan. Hindari konversi seluruh nominal ke `float` karena angka besar dapat kehilangan presisi. Untuk hasil numerik SQLite, periksa kembali konversi ke dua desimal menggunakan data uji.
3. Tampilkan total yang sudah dihitung oleh `MonitoringData`. Jangan menjumlahkan nilai baris yang sudah diformat. Tidak diperlukan perubahan pada kueri, skema, impor, ekspor, susunan halaman, maupun aturan data untuk koreksi tampilan ini.
4. Setelah disepakati, jalankan kembali delapan kasus di atas dan tes regresi rupiah bulat. Jika semuanya lulus, pindahkan tes render ke `tests/Feature/` dengan persetujuan tim agar pemeriksaan ikut berjalan otomatis.

Usulan ini belum diterapkan ke kode produksi. Konfirmasi PIC untuk K03 tetap diperlukan terkait pemilihan NOMINAL atau AMOUNT, perlakuan pecahan dan aturan pembulatan resmi.
