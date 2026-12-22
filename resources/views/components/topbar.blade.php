<header class="topbar bsb-topbar">
    <button class="menu-switch" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar" id="toggle">
        <i data-icon="PanelLeftOpen"></i>
    </button>
    <div class="product"><b>E-Channel</b><span>/</span> EDC &amp; Mini ATM</div>
    <img src="{{ asset('images/ampera-panorama.svg') }}" class="bsb-topbar-watermark" alt="" aria-hidden="true">
    <div class="profile">
        @can('imports.create')
            <a class="button primary compact" href="{{ route('impor') }}"><i data-icon="CloudUpload"></i> Impor<span> data</span></a>
        @elsecan('imports.history')
            <a class="button compact" href="{{ route('impor.history') }}"><i data-icon="Database"></i> Riwayat<span> impor</span></a>
        @endcan
        <div class="identity">
            <div class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
            <div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->getRoleNames()->first() }}</small></div>
        </div>
    </div>
</header>
