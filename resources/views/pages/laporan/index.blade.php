@extends('layouts.app')
@section('title', 'Laporan')
@section('subtitle', 'Rekap harian, per cabang, dan per mesin berdasarkan filter aktif.')
@section('actions')
    <div class="actions">
        @can('reports.export')
            <a class="button" data-no-loading href="{{ route('laporan.ekspor', ['format' => 'csv'] + $reportFilter) }}"><i data-icon="FileDown"></i>CSV</a>
            <a class="button" data-no-loading href="{{ route('laporan.ekspor', ['format' => 'xlsx'] + $reportFilter) }}"><i data-icon="FileDown"></i>XLSX</a>
        @endcan
        @can('reports.print')
            <a class="button primary" href="{{ route('laporan.cetak', $reportFilter) }}"><i data-icon="Printer"></i>Cetak</a>
        @endcan
    </div>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches"/>
    <x-stats :summary="$summary"/>
    <div class="actions report-controls">
        <nav class="report-sections" aria-label="Bagian laporan">
            <a href="#rekap-harian">Rekap harian</a>
            <a href="#rekap-cabang">Rekap cabang</a>
            <a href="#rekap-mesin">Rekap mesin</a>
        </nav>
        <form method="get" action="{{ route('laporan') }}" class="per-page-form">
            @foreach ($reportFilter as $key => $value)
                @if ($value !== null && $value !== '')
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <label class="per-page-control">
                <span>Tampilkan</span>
                <select name="per_page" aria-label="Jumlah baris per halaman untuk semua rekap" onchange="this.form.submit()">
                    @foreach (\App\Http\Requests\PeriodRequest::PER_PAGE_OPTIONS as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <span>baris per tabel</span>
            </label>
            <noscript><button type="submit" class="button">Terapkan</button></noscript>
        </form>
    </div>
    @if (($summary['zeroNominal'] ?? 0) > 0 || ($summary['pairedRows'] ?? 0) > 0)
        <div class="notice" role="status">
            <i data-icon="Info"></i>
            <span>
                Catatan kualitas data (menunggu aturan K03):
                @if (($summary['zeroNominal'] ?? 0) > 0)
                    <strong>{{ $summary['zeroNominal'] }} baris</strong> bernominal Rp0 (mis. inquiry/cek saldo).
                @endif
                @if (($summary['pairedRows'] ?? 0) > 0)
                    <strong>{{ $summary['pairedRows'] }} baris MINI ATM</strong> memiliki terminal, waktu, dan nominal yang sama (potensi pasangan PCODE).
                @endif
                Total masih menjumlahkan seluruh baris published.
            </span>
        </div>
    @endif
    <section id="rekap-harian" class="panel report-section">
        <div class="section-title">
            <h2>Rekap harian</h2>
            <x-dashboard-back :filter="$filter"/>
            <div class="actions">
                <x-badge>{{ $dailySummary->total() }} hari bertransaksi</x-badge>
            </div>
        </div>
        <x-daily-table :rows="$dailySummary" :summary="$summary">
            {{ $dailySummary->links() }}
        </x-daily-table>
    </section>
    <section id="rekap-cabang" class="panel report-section">
        <div class="section-title">
            <h2>Rekap per cabang</h2>
            <div class="actions">
                <x-badge>{{ $branchSummary->total() }} cabang</x-badge>
                @can('reports.export')
                    <a class="link" data-no-loading href="{{ route('laporan.ekspor', ['format' => 'csv', 'type' => 'cabang'] + $reportFilter) }}">CSV cabang</a>
                @endcan
            </div>
        </div>
        <x-branch-table :rows="$branchSummary" :summary="$summary">
            {{ $branchSummary->links() }}
        </x-branch-table>
    </section>
    <section id="rekap-mesin" class="panel report-section">
        <div class="section-title">
            <h2>Rekap per mesin</h2>
            <div class="actions">
                <x-badge>{{ $machineSummary->total() }} mesin</x-badge>
                @can('reports.export')
                    <a class="link" data-no-loading href="{{ route('laporan.ekspor', ['format' => 'csv', 'type' => 'mesin'] + $reportFilter) }}">CSV mesin</a>
                    <a class="link" data-no-loading href="{{ route('laporan.ekspor', ['format' => 'csv', 'type' => 'detail'] + $reportFilter) }}">CSV detail</a>
                @endcan
            </div>
        </div>
        <x-machine-table :rows="$machineSummary" :summary="$summary">
            {{ $machineSummary->links() }}
        </x-machine-table>
    </section>
    <p class="footnote">Total harian, cabang, dan mesin menggunakan sumber kueri yang sama. QRIS dan klasifikasi transaksi sukses belum termasuk dalam rekap.</p>
@endsection
