@extends('layouts.auth')
@section('title', 'Masuk')
@section('content')
    <div class="icon-tile"><i data-icon="LockKeyhole"></i></div>
    <h2>Masuk ke E-Channel</h2>
    <p>Gunakan akun demo untuk melihat menu sesuai peranmu.</p>
    @if (isset($wait))
        <div class="notice error" role="alert">Terlalu banyak percobaan masuk. Coba lagi dalam {{ $wait }} detik.</div>
    @elseif ($errors->any())
        <div class="notice error" role="alert">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label>Email
            <input type="email" name="email" placeholder="administrator@edc.test" value="{{ is_string(old('email')) ? old('email') : '' }}" required autocomplete="username">
        </label>
        <label>Kata sandi
            <span class="pass-field">
                <input id="password" type="password" name="password" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                <button type="button" id="reveal" aria-label="Tampilkan kata sandi" aria-pressed="false"><i data-icon="Eye"></i></button>
            </span>
        </label>
        <button type="submit" class="button primary">Masuk <i data-icon="ArrowRight"></i></button>
    </form>
    <p class="tip">Email dan kata sandi awal muncul di terminal saat instalasi pertama.</p>
@endsection
