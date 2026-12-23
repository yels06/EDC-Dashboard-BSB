<nav class="mobile-nav" aria-label="Navigasi utama">
    @foreach (config('menu') as $route => $item)
        @isset($item['mobile'])
            @can($item['permission'])
                <a href="{{ route($route) }}" @if(request()->routeIs($route, $route.'.*')) aria-current="page" @endif>
                    <i data-icon="{{ $item['icon'] }}"></i>
                    {{ $item['mobile'] }}
                </a>
            @endcan
        @endisset
    @endforeach
    <button type="button" data-open-menu aria-expanded="false" aria-controls="sidebar">
        <i data-icon="Menu"></i>
        Menu
    </button>
</nav>
