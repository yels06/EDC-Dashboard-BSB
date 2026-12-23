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
            <div class="section-title"><h2>Penghapusan cabang</h2></div>
            <div class="branch-danger">
                <div>
                    <p class="font-semibold">{{ $branch->usageSummary() }}</p>
                    <p class="muted">{{ $branch->hasUsage()
                        ? 'Cabang belum dapat dihapus karena masih digunakan.'
                        : 'Penghapusan bersifat permanen.' }}</p>
                </div>
                @include('pages.pengaturan.branch-delete', ['label' => 'Hapus cabang'])
            </div>
        </section>
    @endif
@endsection
