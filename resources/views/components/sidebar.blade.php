
<aside id="sidebar" aria-label="Navigasi aplikasi">

    <div class="sidebar-head">
        <div class="bsb-sidebar-brand">
            <img
                src="{{ asset('images/logo-bsb.webp') }}"
                alt="Bank Sumsel Babel"
                class="bsb-brand-logo"
                width="2172" height="724"
            >
            <span class="bsb-brand-title">E-Channel Monitoring</span>
            <span class="bsb-brand-subtitle">EDC &amp; Mini ATM</span>
        </div>

        <x-account-identity />
        <button class="menu-switch" type="button" data-close-menu aria-label="Tutup menu">
            <i data-icon="X"></i>
        </button>
    </div>

    <div class="nav-section">MENU UTAMA</div>

    <nav aria-label="Menu utama">
        @foreach (config('menu') as $route => $item)
            @can($item['permission'])
                <a href="{{ route($route) }}" @isset($item['mobile']) data-mobile-tab @endisset
                    @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif>
                    <i data-icon="{{ $item['icon'] }}"></i>
                    {{ $item['label'] }}
                </a>
            @endcan
        @endforeach
        @can('imports.create')
            <a class="mobile-extra" href="{{ route('impor') }}" @if(request()->routeIs('impor')) aria-current="page" @endif>
                <i data-icon="CloudUpload"></i> Impor data
            </a>
        @endcan
        @can('imports.history')
            <a class="mobile-extra" href="{{ route('impor.history') }}" @if(request()->routeIs('impor.history', 'impor.show')) aria-current="page" @endif>
                <i data-icon="Database"></i> Riwayat impor
            </a>
        @endcan
    </nav>

    <div class="side-bottom">
        <div class="demo-flag">
            <i data-icon="Database"></i> Data sintetis
        </div>

        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="sign-out" type="submit">
                <i data-icon="LogOut"></i> Keluar
            </button>
        </form>
    </div>

</aside>
