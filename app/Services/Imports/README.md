# C02–C08 · Impor data sintetis oleh Arif

Mulai di `/impor`. Lihat [progres Arif](../../../docs/progress-arif.md) untuk format sementara, batas unggahan, hak akses dan langkah uji.

1. `SpreadsheetSource` menerapkan `ImportSource::rows()`. PhpSpreadsheet membaca XLSX. Pembaca CSV mempertahankan kode dan desimal sebagai teks. Ubah pemetaan header di `config/imports.php`.
2. `RowNormalizer` memeriksa tipe dan bentuk tiap nilai. Adapter ODBC mendatang dapat memetakan baris sumber ke kunci yang sama dan memanggil normalisasi ini tanpa membuat berkas perantara.
3. `ImportValidator` memeriksa cabang, master, periode, dan duplikasi. `Inspection` memuat hasil normalisasi dan lokasi kesalahan. `TransactionPeriods` memeriksa juga batch lama dari seeder.
4. `BatchAccess` membatasi riwayat dan tindakan. `ImportService` memeriksa ulang berkas dan data di dalam transaksi publikasi. `BatchWriter` hanya menulis hasil yang valid dalam transaksi tersebut.
5. Penarikan dan pemulihan mengubah status dengan pemeriksaan relasi. Hanya kombinasi master dan transaksi berstatus `published` yang masuk ke rekap.

Belum ada koneksi ODBC. Tunggu kontrak sumber, ID transaksi resmi dan kebijakan koreksi sebelum mengaktifkan pengambilan berkala.
