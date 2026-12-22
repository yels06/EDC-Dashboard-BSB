# C02–C07 · Modul impor milik Carlos

Halaman awal berada di resources/views/pages/impor/index.blade.php. Belum ada endpoint untuk menerima berkas.

1. Gunakan PhpSpreadsheet untuk dua sheet master rincian dan tiga kanal transaksi. Saat membaca CSV, tentukan jenis sumber lebih dahulu. Pertahankan kode sebagai teks dan gabungkan validasi setelah normalisasi.
2. Simpan berkas di penyimpanan privat. Pratinjau harus menjelaskan nomor baris, sheet, ID yang bermasalah dan alasannya. Jangan mengubah rekap sebelum konfirmasi.
3. Kaitkan transaksi dengan snapshot mesin yang sesuai tanggal dan cabang. Tolak duplikat dan tahan periode tumpang tindih sampai ada keputusan K02. Gunakan satu transaksi MySQL per batch dan pastikan versi master tidak tumpang tindih.
4. Periksa izin imports.create dan cakupan cabang pada setiap langkah. Gunakan imports.history untuk riwayat. Rekap hanya membaca batch berstatus published.
5. Gunakan berkas sintetis sesuai AD02. Pastikan U01–U05 lolos sebelum integrasi dengan data yang telah diizinkan.
