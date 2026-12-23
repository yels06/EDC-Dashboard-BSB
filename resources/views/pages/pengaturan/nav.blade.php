<nav class="admin-nav" aria-label="Pengaturan">
    <a href="{{ route('pengaturan') }}" @if(request()->routeIs('pengaturan', 'pengaturan.pengguna.*')) aria-current="page" @endif>Pengguna</a>
    <a href="{{ route('pengaturan.aktivitas') }}" @if(request()->routeIs('pengaturan.aktivitas')) aria-current="page" @endif>Riwayat aktivitas</a>
</nav>
