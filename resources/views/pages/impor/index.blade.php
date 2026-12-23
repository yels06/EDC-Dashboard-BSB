@extends('layouts.app')
@section('title', 'Impor data')
@section('subtitle', 'Periksa data sintetis sebelum Administrator memublikasikannya ke dashboard dan laporan.')
@section('actions')
    @can('imports.history')
        <a class="button" href="{{ route('impor.history') }}"><i data-icon="Database"></i>Riwayat impor</a>
    @endcan
@endsection
@section('content')
    <x-feedback />
    <section class="panel">
        <div class="section-title">
            <h2>Unggah berkas</h2>
            <x-badge>CSV atau XLSX · Maks. {{ config('imports.max_kb') / 1024 }} MiB</x-badge>
        </div>
        <div class="px-5">
            <p class="notice"><i data-icon="Info"></i>Untuk data baru, unggah master mesin dan konfirmasi publikasi hingga berstatus Terbit. Setelah itu, unggah dan publikasikan transaksi.</p>
        </div>
        <form id="import-upload" class="admin-form" action="{{ route('impor.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            <label>Jenis data
                <select name="source" required>
                    <option value="">Pilih jenis data</option>
                    <option value="master" @selected(old('source') === 'master')>Master mesin</option>
                    <option value="transaksi" @selected(old('source') === 'transaksi')>Transaksi</option>
                </select>
            </label>
            <label>Jenis mesin atau kanal CSV
                <select name="sheet">
                    <option value="">Kosongkan untuk XLSX</option>
                    @foreach (collect(config('imports.sheets'))->flatten()->unique() as $sheet)
                        <option @selected(old('sheet') === $sheet)>{{ $sheet }}</option>
                    @endforeach
                </select>
            </label>
            <label>Berkas sintetis
                <input type="file" name="file" accept=".csv,.xlsx" required aria-describedby="batas-unggah">
            </label>
            <div class="admin-actions admin-wide">
                <button class="button primary" type="submit" aria-haspopup="dialog" aria-controls="import-dialog"><i data-icon="CloudUpload"></i>Periksa dan pratinjau</button>
                <p class="muted" id="batas-unggah">Maksimal {{ number_format(config('imports.max_rows'), 0, ',', '.') }} baris data per berkas. Jangan unggah data bank asli.</p>
            </div>
        </form>
    </section>

    <dialog id="import-dialog" class="import-dialog" aria-labelledby="import-title" aria-describedby="import-file">
        <div class="import-heading">
            <div>
                <h2 id="import-title">Pratinjau impor</h2>
                <p id="import-file" class="muted wrap-anywhere"></p>
            </div>
            <form method="dialog">
                <button class="button" type="submit" aria-label="Tutup pratinjau" autofocus><i data-icon="X"></i></button>
            </form>
        </div>
        <div class="import-result" aria-live="polite"></div>
        <div class="import-actions">
            <form method="dialog">
                <button class="button" type="submit">Tutup</button>
            </form>
        </div>
    </dialog>

    <section class="panel">
        <div class="section-title"><h2>Format dan contoh data</h2><x-badge tone="lilac">XLSX dan CSV</x-badge></div>
        <div class="px-5 pb-5 space-y-4">
            <div class="space-y-2">
                <h3 class="font-semibold">XLSX sumber EDC dan Mini ATM</h3>
                <p>Lembar EDC dan MINI ATM digunakan untuk master, dengan header pada baris pertama atau kedua. Lembar gabungan DATA MESIN EDC DAN MINI ATM dilewati agar mesin tidak dihitung dua kali.</p>
                <p class="muted">Master menggunakan kolom KANTOR, TGL_AKTIF, ID_EDC, STS dan MERCHANT. Transaksi dari lembar ON US, OFF US dan MINI ATM menggunakan LOCAL_DATE, LOCAL_TIME, VXEDCC, VXBRCH, NOMINAL, AMOUNT, PCODE dan RESPCODE. Kolom lainnya pada format sumber tidak dimasukkan ke rekap.</p>
                <p class="muted">Administrator seluruh cabang dengan izin pengaturan dapat mendaftarkan kode kantor baru saat publikasi master. Nama awal mengikuti kode kantor dan dapat disesuaikan melalui Pengaturan Cabang.</p>
            </div>
            <p>Format baku di bawah tetap dapat digunakan untuk XLSX dengan header pada baris pertama setiap lembar. Untuk CSV, pilih satu jenis mesin atau kanal dan gunakan UTF-8 dengan pemisah koma atau titik koma.</p>
            @php
                $examples = [
                    'master' => ['Master mesin', 'EDC', '0007,A,Toko Contoh,2026-12-20,'],
                    'transaksi' => ['Transaksi', 'ON US', 'T01,A,2026-12-20,09:15:00,ON US,12500.00'],
                ];
            @endphp
            @foreach ($examples as $source => [$title, $sheet, $row])
                @php($csv = implode(',', array_keys(config("imports.headers.$source")))."\r\n".$row."\r\n")
                <div class="space-y-2">
                    <div class="admin-actions">
                        <h3 class="font-semibold">{{ $title }}</h3>
                        <span class="muted">Lembar XLSX · {{ implode(', ', config("imports.sheets.$source")) }}</span>
                    </div>
                    <pre class="overflow-x-auto rounded-lg bg-slate-50 p-3 text-sm" tabindex="0">{{ $csv }}</pre>
                    <a class="link" download="contoh-{{ $source }}.csv" href="data:text/csv;charset=utf-8,{{ rawurlencode($csv) }}">
                        <i data-icon="FileDown"></i>Unduh contoh CSV {{ $title }} ({{ $sheet }})
                    </a>
                </div>
            @endforeach
            <p class="muted">Sesuaikan contoh dengan cabang Anda dan masa berlaku mesin. Simpan kode terminal dan cabang sebagai teks agar angka nol di depan tetap ada. Gunakan tanggal YYYY-MM-DD dan jam HH:mm:ss. Tanggal SELESAI termasuk masa berlaku dan boleh kosong. Tulis nominal tanpa pemisah ribuan, dengan titik untuk desimal.</p>
        </div>
    </section>
@endsection
