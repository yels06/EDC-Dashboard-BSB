@extends('layouts.app')
@section('title', $account->exists ? 'Kelola pengguna' : 'Tambah pengguna')
@section('subtitle', $account->exists ? $account->email : 'Akun baru akan langsung aktif setelah disimpan.')
@section('content')
    @include('pages.pengaturan.nav')
    <x-feedback />
    <section class="panel">
        <div class="section-title">
            <h2>Identitas dan hak akses</h2>
            @if ($account->exists)
                <x-badge :tone="$account->is_active ? 'green' : 'coral'">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
            @endif
        </div>
        <form class="admin-form" method="post" action="{{ $account->exists ? route('pengaturan.pengguna.update', $account) : route('pengaturan.pengguna.store') }}">
            @csrf
            @if ($account->exists)
                @method('PUT')
            @endif
            <label>Nama lengkap
                <input name="name" value="{{ is_string(old('name')) ? old('name') : $account->name }}" maxlength="255" required>
            </label>
            <label>Email
                <input type="email" name="email" value="{{ is_string(old('email')) ? old('email') : $account->email }}" maxlength="255" required autocomplete="off">
            </label>
            <label>Peran
                <select name="role" required>
                    <option value="">Pilih peran</option>
                    @foreach (array_keys(config('access')) as $role)
                        <option @selected(old('role', $account->exists ? $account->getRoleNames()->first() : null) === $role)>{{ $role }}</option>
                    @endforeach
                </select>
            </label>
            <label>Akses cabang
                <select name="branch_id">
                    <option value="">Belum ditugaskan</option>
                    <option value="all" @selected(old('all_branches', $account->all_branches))>Seluruh cabang</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected(! old('all_branches', $account->all_branches) && old('branch_id', $account->branch_id) == $branch->id)>{{ $branch->code }} · {{ $branch->name }}</option>
                    @endforeach
                </select>
            </label>
            <p class="muted admin-wide">Pengguna tanpa penugasan tidak dapat melihat data cabang. Hanya Administrator dengan akses seluruh cabang yang dapat mengelola akun dan cabang.</p>
            @if ($account->exists)
                <p class="muted admin-wide">Perubahan email, peran, atau akses cabang mengakhiri sesi pengguna.</p>
            @else
                @include('pages.pengaturan.password')
            @endif
            <div class="admin-actions admin-wide">
                <button type="submit" class="button primary">{{ $account->exists ? 'Simpan perubahan' : 'Buat akun' }}</button>
                <a href="{{ route('pengaturan') }}" class="button">Batal</a>
            </div>
        </form>
    </section>
    @if ($account->exists)
        <section class="panel">
            <div class="section-title"><h2>Atur ulang kata sandi</h2></div>
            <form class="admin-form" method="post" action="{{ route('pengaturan.pengguna.password', $account) }}">
                @csrf
                @method('PATCH')
                @include('pages.pengaturan.password')
                <div class="admin-actions admin-wide">
                    <button type="submit" class="button">Atur ulang kata sandi</button>
                    <span class="muted">Pengguna harus masuk kembali dengan kata sandi baru.</span>
                </div>
            </form>
        </section>
        <section class="panel">
            <div class="section-title"><h2>Status akun</h2></div>
            <form class="admin-form" method="post" action="{{ route('pengaturan.pengguna.status', $account) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $account->is_active ? '0' : '1' }}">
                <div class="admin-actions admin-wide">
                    <button type="submit" class="button">{{ $account->is_active ? 'Nonaktifkan akun' : 'Aktifkan akun' }}</button>
                    <span class="muted">{{ $account->is_active ? 'Semua sesi pengguna ini akan berakhir.' : 'Pengguna dapat masuk kembali dengan hak akses yang tersimpan.' }}</span>
                </div>
            </form>
        </section>
    @endif
@endsection
