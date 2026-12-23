@extends('layouts.app')
@section('title', 'Cabang')
@section('subtitle', 'Kelola kode dan nama cabang untuk penempatan mesin dan penugasan pengguna.')
@section('content')
    @include('pages.pengaturan.nav')
    <x-feedback />
    <section class="panel">
        <div class="section-title">
            <h2>Daftar cabang <span class="muted">({{ $branches->total() }})</span></h2>
            <a href="{{ route('pengaturan.cabang.create') }}" class="button primary">Tambah cabang</a>
        </div>
        <x-data-table caption="Daftar cabang" :headers="['Kode', 'Nama cabang', 'Relasi', 'Tindakan']">
            @forelse ($branches as $branch)
                <tr>
                    <td><b>{{ $branch->code }}</b></td>
                    <td>{{ $branch->name }}</td>
                    <td>{{ $branch->usageSummary() }}</td>
                    <td>
                        <div class="admin-actions">
                            <a href="{{ route('pengaturan.cabang.edit', $branch) }}" class="button">Kelola <span class="sr-only">{{ $branch->name }}</span></a>
                            @include('pages.pengaturan.branch-delete')
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">Belum ada cabang.</td></tr>
            @endforelse
        </x-data-table>
        {{ $branches->links() }}
    </section>
    <p class="footnote">Buka tab Pengguna dan pilih Kelola untuk menugaskan pengguna ke cabang.</p>
@endsection
