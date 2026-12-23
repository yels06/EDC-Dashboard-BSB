@extends('layouts.app')
@section('title', 'Monitoring Transaksi')
@section('subtitle', 'Cari terminal atau merchant dan periksa baris transaksi dari setiap kanal.')
@section('actions')
    <x-dashboard-back :filter="$filter"/>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches" :search="true"/>
    <div class="stats stats-compact" aria-label="Ringkasan transaksi hasil filter">
        <x-stat-card title="Total nominal" :value="'Rp'.number_format($summary['total'], 0, ',', '.')" icon="Banknote" tone="lilac"/>
        <x-stat-card title="Baris transaksi" :value="$summary['qty']" icon="ArrowRightLeft" tone="sky"/>
        <x-stat-card title="Mesin bertransaksi" :value="$summary['active'].' / '.$summary['population']" icon="CircleCheck" tone="green"/>
    </div>
    <section class="panel">
        <div class="section-title">
            <h2>Daftar transaksi</h2>
            <div class="actions">
                <form method="get" action="{{ url()->current() }}" class="per-page-form" aria-label="Jumlah baris per halaman">
                    @foreach (collect($filter)->except('per_page') as $key => $value)
                        @if ($value !== null && $value !== '')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <label class="per-page-control">
                        <span>Tampilkan</span>
                        <select name="per_page" aria-label="Jumlah data per halaman" onchange="this.form.submit()">
                            @foreach (\App\Http\Requests\PeriodRequest::PER_PAGE_OPTIONS as $option)
                                <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <span>baris</span>
                    </label>
                    <noscript><button type="submit" class="button">Terapkan</button></noscript>
                </form>
            </div>
        </div>
        <x-transaction-table :records="$records"/>
        {{ $records->links() }}
    </section>
    <p class="footnote">Total memakai kolom NOMINAL dari semua hasil filter. Penentuan transaksi sukses menunggu aturan kode respons.</p>
@endsection
