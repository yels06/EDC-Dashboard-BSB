# C02–C08 · Impor data sintetis oleh Arif

Mulai di `/impor`. Lihat [progres Arif](../../../docs/progress-arif.md) untuk format sementara, batas unggahan, hak akses dan langkah uji.

1. `SpreadsheetSource` menerapkan `ImportSource::rows()`. PhpSpreadsheet membaca XLSX. Pembaca CSV mempertahankan kode dan desimal sebagai teks. Ubah pemetaan header di `config/imports.php`.
2. `RowNormalizer` memeriksa tipe dan bentuk tiap nilai. Adapter ODBC mendatang dapat memetakan baris sumber ke kunci yang sama dan memanggil normalisasi ini tanpa membuat berkas perantara.
3. `ImportValidator` memeriksa cabang, master, periode, dan duplikasi. `Inspection` memuat hasil normalisasi dan lokasi kesalahan. `TransactionPeriods` memeriksa juga batch lama dari seeder.
4. `BatchAccess` membatasi riwayat dan tindakan. `ImportService` memeriksa ulang berkas dan data di dalam transaksi publikasi. `BatchWriter` hanya menulis hasil yang valid dalam transaksi tersebut.
5. Penarikan dan pemulihan mengubah status dengan pemeriksaan relasi. Hanya kombinasi master dan transaksi berstatus `published` yang masuk ke rekap.

Workbook sumber dapat diunggah langsung. Master membaca EDC dan MINI ATM dengan header baris pertama atau kedua. Lembar gabungan DATA MESIN EDC DAN MINI ATM adalah rekap. Transaksi membaca ON US, OFF US dan MINI ATM. Pemetaan `config/imports.php` menyimpan terminal, kantor, tanggal, nominal, amount, PCODE, RESPCODE dan status mesin yang diperlukan. Pengaturan printer XLSX diperbolehkan pada bagian arsipnya yang khusus.

Publikasikan master terlebih dahulu. Kode kantor valid yang belum terdaftar diperlihatkan di pratinjau master kepada Administrator seluruh cabang yang memiliki izin pengaturan. Kantor baru, tautan batch dan penempatan mesin dibuat dalam transaksi publikasi yang sama. Nama sementara berupa Cabang diikuti kode kantor perlu disesuaikan dengan nama resmi. Kode kantor yang dikirim sebagai angka mengikuti nilai bulat pada berkas, sementara kode yang disimpan sebagai teks mempertahankan nol di depan.

Pengecekan baris transaksi yang sama mencakup kolom sumber yang dinormalisasi, termasuk PCODE dan RESPCODE pada workbook sumber. Pembatasan periode antarbatch tetap berlaku sampai tersedia identitas transaksi resmi.

Belum ada koneksi ODBC. Tunggu kontrak sumber, ID transaksi resmi dan kebijakan koreksi sebelum mengaktifkan pengambilan berkala.
