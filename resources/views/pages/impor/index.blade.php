@extends('layouts.app')
@section('title', 'Impor data')
@section('subtitle', 'Format sumber yang direncanakan untuk impor master dan transaksi.')
@section('content')
    <div class="notice"><i data-icon="Info"></i> Unggahan belum aktif. Gunakan data sintetis yang dibuat saat instalasi.</div>
    <section class="panel">
        <div class="section-title"><h2>Rencana berkas masukan</h2><x-badge>Pratinjau</x-badge></div>
        <x-data-table caption="Format sumber" :headers="['Berkas', 'Sheet atau pilihan', 'Pemeriksaan utama']">
            <tr><td>Master XLSX</td><td>EDC, MINI ATM</td><td>ID unik, jenis mesin dan kode kantor</td></tr>
            <tr><td>Transaksi XLSX</td><td>ON US, OFF US, MINI ATM</td><td>Terminal, cabang, tanggal, jam dan nominal</td></tr>
            <tr><td>CSV</td><td>Satu jenis sumber per berkas</td><td>Kolom, pemisah dan kesesuaian dengan format XLSX</td></tr>
        </x-data-table>
    </section>
    @can('imports.history')
        <p class="footnote">Riwayat unggahan akan tersedia setelah pengimpor terhubung. Data contoh dibuat langsung oleh seeder.</p>
    @endcan
@endsection
