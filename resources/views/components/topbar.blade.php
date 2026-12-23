<header class="topbar bsb-topbar">
    <button class="menu-switch" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar" data-open-menu>
        <i data-icon="PanelLeftOpen"></i>
    </button>
    <x-brand />
    <div class="product"><b>E-Channel</b><span>/</span> EDC &amp; Mini ATM</div>
    <img src="{{ asset('images/ampera-panorama.svg') }}" class="bsb-topbar-watermark" alt="" aria-hidden="true">
    <div class="profile">
        @can('imports.create')
            <a class="button primary compact" href="{{ route('impor') }}"><i data-icon="CloudUpload"></i> Impor<span> data</span></a>
        @elsecan('imports.history')
            <a class="button compact" href="{{ route('impor.history') }}"><i data-icon="Database"></i> Riwayat<span> impor</span></a>
        @endcan
        <x-account-identity />
    </div>
</header>
