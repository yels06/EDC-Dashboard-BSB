@extends('layouts.auth')
@section('title', 'Akses terbatas')
@section('content')
    <div class="icon-tile"><i data-icon="ShieldCheck"></i></div>
    <p class="eyebrow">403</p>
    <h2>Akses terbatas</h2>
    <p>Akun ini tidak memiliki izin untuk membuka halaman atau cabang tersebut.</p>
    @auth
        <a class="button primary mt-5" href="{{ route('home') }}">Kembali ke beranda</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit" class="button">Keluar</button></form>
    @else
        <a class="button primary mt-5" href="{{ route('login') }}">Masuk</a>
    @endauth
@endsection
