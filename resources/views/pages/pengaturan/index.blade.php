@extends('layouts.app')
@section('title', 'Pengaturan')
@section('subtitle', 'Periksa hak akses dasar setiap peran pada versi demo.')
@section('content')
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
    <p class="footnote">Matriks ini mengikuti konfigurasi awal. Pengelolaan akun, cabang dan log aktivitas masih dalam rencana pengembangan.</p>
@endsection
