@extends('layouts.app')
@section('title', 'Monitoring Transaksi')
@section('subtitle', 'Cari terminal atau merchant dan periksa baris transaksi dari setiap kanal.')
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches" :search="true"/>
    <section class="panel">
        <div class="section-title"><h2>{{ $summary['qty'] }} baris transaksi</h2><strong>Rp{{ number_format($summary['total'], 0, ',', '.') }}</strong></div>
        <x-transaction-table :records="$records"/>
        {{ $records->links() }}
    </section>
    <p class="footnote">Total memakai kolom NOMINAL dari semua hasil filter. Penentuan transaksi sukses menunggu aturan kode respons.</p>
@endsection
