<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest">
    <main class="login-frame">
        <section class="welcome">
            <x-brand />
            <div>
                <span class="eyebrow">E-CHANNEL</span>
                <h1>Monitoring EDC<br>dan Mini ATM</h1>
                <p>Telusuri transaksi, lihat aktivitas mesin, dan periksa rekap harian dari satu tempat.</p>
            </div>
            <div class="welcome-note"><i data-icon="Database"></i> Lingkungan lokal · Data sintetis</div>
        </section>
        <section class="signin">@yield('content')</section>
    </main>
</body>
</html>
