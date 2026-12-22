@extends('layouts.app')
@section('title', 'Pengaturan')
@section('subtitle', isset($accounts) ? 'Kelola akun, akses cabang dan peran pengguna.' : 'Periksa hak akses setiap peran.')
@section('content')
    @isset($accounts)
        @include('pages.pengaturan.nav')
        <x-feedback />
        <section class="panel">
            <div class="section-title">
                <h2>Pengguna <span class="muted">({{ $accounts->total() }})</span></h2>
                <a class="button primary" href="{{ route('pengaturan.pengguna.create') }}">Tambah pengguna</a>
            </div>
            <form class="filter" method="get" action="{{ route('pengaturan') }}">
                <label class="wide">Cari pengguna
                    <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama atau email" maxlength="80">
                </label>
                <label>Peran
                    <select name="role">
                        <option value="">Semua peran</option>
                        @foreach (array_keys(config('access')) as $role)
                            <option @selected(($filter['role'] ?? '') === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Status
                    <select name="status">
                        <option value="">Semua status</option>
                        <option value="aktif" @selected(($filter['status'] ?? '') === 'aktif')>Aktif</option>
                        <option value="nonaktif" @selected(($filter['status'] ?? '') === 'nonaktif')>Nonaktif</option>
                    </select>
                </label>
                <div class="filter-actions">
                    <button class="button primary" type="submit"><i data-icon="ListFilter"></i> Terapkan</button>
                    <a class="button" href="{{ route('pengaturan') }}">Atur ulang</a>
                </div>
            </form>
            <x-data-table caption="Daftar pengguna" :headers="['Pengguna', 'Peran', 'Akses cabang', 'Status', 'Tindakan']">
                @forelse ($accounts as $account)
                    <tr>
                        <td>
                            <a class="link" href="{{ route('pengaturan.pengguna.edit', $account) }}">{{ $account->name }}</a>
                            <span class="muted">{{ $account->email }}</span>
                        </td>
                        <td>{{ $account->getRoleNames()->join(', ') }}</td>
                        <td>{{ $account->all_branches ? 'Seluruh cabang' : ($branches[$account->branch_id] ?? 'Belum ditugaskan') }}</td>
                        <td><x-badge :tone="$account->is_active ? 'green' : 'coral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge></td>
                        <td><a class="button" href="{{ route('pengaturan.pengguna.edit', $account) }}">Kelola <span class="sr-only">{{ $account->name }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">Tidak ada pengguna yang cocok dengan filter.</td></tr>
                @endforelse
            </x-data-table>
            {{ $accounts->links() }}
        </section>
    @endisset
    <section class="panel">
        <div class="section-title"><h2>Hak akses per peran</h2><x-badge>Hanya baca</x-badge></div>
        @php
            $matrix = collect(config('menu'))->pluck('label', 'permission')->all() + [
                'imports.create' => 'Halaman impor', 'imports.history' => 'Riwayat impor',
                'reports.export' => 'Ekspor laporan', 'reports.print' => 'Cetak laporan',
            ];
        @endphp
        <x-data-table caption="Matriks akses awal" :headers="['Menu atau tindakan', ...array_keys(config('access'))]">
            @foreach ($matrix as $permission => $label)
                <tr>
                    <td>{{ $label }}</td>
                    @foreach (config('access') as $rights)
                        <td>@if(in_array($permission, $rights, true))<x-badge tone="green">Ya</x-badge>@else<span class="muted">Tidak</span>@endif</td>
                    @endforeach
                </tr>
            @endforeach
        </x-data-table>
    </section>
    <p class="footnote">Matriks mengikuti konfigurasi awal sambil menunggu persetujuan pembimbing.</p>
@endsection
