<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>Cetak laporan EDC dan Mini ATM</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="print-view">
    <main>
        <div class="actions">
            <a class="button" href="{{ route('laporan', $filter) }}">Kembali</a>
            <button type="button" class="button primary" data-print>Cetak atau simpan PDF</button>
        </div>
        <div class="heading">
            <div>
                <p>E-Channel · Data sintetis</p>
                <h1>Rekap EDC dan Mini ATM</h1>
                <p>{{ $filter['start'] }} hingga {{ $filter['end'] }} · {{ $filter['channel'] ?? 'Semua kanal' }} · {{ isset($filter['branch']) ? 'Cabang '.$filter['branch'] : 'Semua cabang yang diizinkan' }}</p>
            </div>
        </div>
        @if (($summary['zeroNominal'] ?? 0) > 0 || ($summary['pairedRows'] ?? 0) > 0)
            <p class="print-note">
                Catatan kualitas data (menunggu K03):
                @if (($summary['zeroNominal'] ?? 0) > 0)
                    {{ $summary['zeroNominal'] }} baris bernominal Rp0.
                @endif
                @if (($summary['pairedRows'] ?? 0) > 0)
                    {{ $summary['pairedRows'] }} baris MINI ATM berpotensi berpasangan pada detik dan nominal yang sama.
                @endif
            </p>
        @endif
        <section class="print-section">
            <h2>Rekap harian</h2>
            <x-daily-table :summary="$summary"/>
        </section>
        <section class="print-section">
            <h2>Rekap per cabang</h2>
            <x-branch-table :rows="$branchSummary" :summary="$summary"/>
        </section>
        <section class="print-section">
            <h2>Rekap per mesin</h2>
            <x-machine-table :rows="$machineSummary" :summary="$summary"/>
        </section>
        <p class="footnote">Dicetak pada {{ now()->translatedFormat('d F Y, H.i') }} WIB. Seluruh tabel menggunakan filter dan sumber kueri yang sama.</p>
    </main>
</body>
</html>
