@extends('layouts.app')
@section('title', 'Laporan')
@section('subtitle', 'Rekap harian jumlah transaksi dan nominal berdasarkan filter.')
@section('actions')
    <div class="actions">
        @can('reports.export')
            @foreach (['csv', 'xlsx'] as $format)
                <a class="button" href="{{ route('laporan.ekspor', ['format' => $format] + $filter) }}"><i data-icon="FileDown"></i>{{ strtoupper($format) }}</a>
            @endforeach
        @endcan
        @can('reports.print')
            <a class="button primary" href="{{ route('laporan.cetak', $filter) }}"><i data-icon="Printer"></i>Cetak</a>
        @endcan
    </div>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches"/>
    <section class="panel">
        <div class="section-title"><h2>Rekap harian</h2><x-badge>{{ $summary['daily']->count() }} hari bertransaksi</x-badge></div>
        <x-daily-table :summary="$summary"/>
    </section>
    <p class="footnote">Nominal mengikuti data sumber. QRIS dan klasifikasi transaksi sukses belum termasuk dalam rekap.</p>
@endsection
