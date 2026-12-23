<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style media="(prefers-reduced-motion: no-preference)">
        @view-transition {
            navigation: auto;
        }
    </style>
    @include('layouts.assets')
</head>
<body class="workspace">
    <div class="page-progress" aria-hidden="true"></div>
    <div id="page-status" role="status" aria-live="polite" aria-atomic="true"></div>
    <a class="skip" href="#main">Langsung ke isi</a>
    <div class="backdrop" data-close-menu hidden></div>
    <x-sidebar />
    <div class="workarea">
        <x-topbar />
        <main id="main" tabindex="-1">
            <header class="heading">
                <div>
                    <h1>@yield('title')</h1>
                    <p>@yield('subtitle')</p>
                </div>
                @yield('actions')
            </header>
            @yield('content')
        </main>
        <footer>Bank Sumsel Babel <span>·</span> E-Channel <span>·</span> Demo lokal dengan data sintetis</footer>
        <x-mobile-nav />
    </div>
</body>
</html>
