<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Cetak rekap harian</title>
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
                <h1>Rekap harian EDC dan Mini ATM</h1>
                <p>{{ $filter['start'] }} hingga {{ $filter['end'] }} · {{ $filter['channel'] ?? 'Semua kanal' }} · {{ isset($filter['branch']) ? 'Cabang '.$filter['branch'] : 'Semua cabang yang diizinkan' }}</p>
            </div>
        </div>
        <x-daily-table :summary="$summary"/>
    </main>
</body>
</html>
