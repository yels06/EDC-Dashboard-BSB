@extends('layouts.app')
@section('title', $branch->exists ? 'Kelola cabang' : 'Tambah cabang')
@section('subtitle', 'Gunakan kode yang sama dengan kode cabang pada berkas impor.')
@section('content')
    @include('pages.pengaturan.nav')
    <x-feedback />
    <section class="panel">
        <div class="section-title"><h2>Identitas cabang</h2></div>
        <form class="admin-form" method="post" action="{{ $branch->exists ? route('pengaturan.cabang.update', $branch) : route('pengaturan.cabang.store') }}">
            @csrf
            @if ($branch->exists)
                @method('PUT')
            @endif
            <label>Kode cabang
                <input name="code" value="{{ is_string(old('code')) ? old('code') : $branch->code }}" required maxlength="32" placeholder="Contoh 001">
            </label>
            <label>Nama cabang
                <input name="name" value="{{ is_string(old('name')) ? old('name') : $branch->name }}" required maxlength="120">
            </label>
            <p class="muted admin-wide">Kode disimpan dengan huruf kapital. Angka nol di depan tetap dipertahankan.</p>
            <div class="admin-actions admin-wide">
                <button type="submit" class="button primary">Simpan cabang</button>
                <a href="{{ route('pengaturan.cabang.index') }}" class="button">Batal</a>
            </div>
        </form>
    </section>
    @if ($branch->exists)
        <section class="panel">
            <details class="p-5">
                <summary class="cursor-pointer font-semibold">Hapus cabang</summary>
                <p class="footnote">Penghapusan permanen hanya tersedia jika cabang belum terkait dengan akun, penempatan mesin, atau riwayat impor.</p>
                <form method="post" action="{{ route('pengaturan.cabang.destroy', $branch) }}">
                    @csrf
                    @method('DELETE')
                    <button class="button" type="submit">Hapus {{ $branch->name }}</button>
                </form>
            </details>
        </section>
    @endif
@endsection
