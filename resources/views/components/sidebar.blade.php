<aside id="sidebar" aria-label="Navigasi aplikasi">
    <div class="sidebar-head">
        <x-brand />
        <button class="menu-switch" type="button" data-close-menu aria-label="Tutup menu"><i data-icon="X"></i></button>
    </div>
    <div class="nav-section">MENU UTAMA</div>
    <nav aria-label="Menu utama">
        @foreach (config('menu') as $route => $item)
            @can($item['permission'])
                <a href="{{ route($route) }}" @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif>
                    <i data-icon="{{ $item['icon'] }}"></i>{{ $item['label'] }}
                </a>
            @endcan
        @endforeach
    </nav>
    <div class="side-bottom">
        <div class="demo-flag"><i data-icon="Database"></i> Data sintetis</div>
        <form action="{{ route('logout') }}" method="post">
            @csrf
            <button class="sign-out" type="submit"><i data-icon="LogOut"></i> Keluar</button>
        </form>
    </div>
</aside>
