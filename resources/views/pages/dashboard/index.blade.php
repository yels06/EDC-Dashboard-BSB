@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Ringkasan transaksi dan aktivitas mesin EDC serta Mini ATM.')
@section('actions')
    <span class="fresh"><i data-icon="Database"></i> {{ $summary['lastImport'] ? 'Data dimuat '.\Carbon\Carbon::parse($summary['lastImport'])->translatedFormat('d M Y, H.i').' WIB' : 'Belum ada transaksi' }}</span>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches"/>
    @if (($summary['zeroNominal'] ?? 0) > 0 || ($summary['pairedRows'] ?? 0) > 0)
        <div class="notice" role="status">
            <i data-icon="Info"></i>
            <span>
                Catatan data (menunggu K03):
                @if (($summary['zeroNominal'] ?? 0) > 0)
                    <strong>{{ $summary['zeroNominal'] }} baris</strong> bernominal Rp0.
                @endif
                @if (($summary['pairedRows'] ?? 0) > 0)
                    <strong>{{ $summary['pairedRows'] }} baris MINI ATM</strong> berpotensi berpasangan (terminal, waktu, dan nominal sama).
                @endif
            </span>
        </div>
    @endif
    <x-stats :summary="$summary" :filter="$filter"/>
    @if (isset($summary['machineTypes']) && $summary['machineTypes']->isNotEmpty())
        <p class="footnote" style="margin-top:-8px;">
            Populasi mesin:
            {{ $summary['machineTypes']->map(fn ($count, $type) => $type.' ('.$count.')')->implode(' · ') }}
        </p>
    @endif
    <div class="charts">
        <section class="panel">
            <div class="section-title"><h2>Nominal per hari</h2><span class="muted">Rupiah</span></div>
            @if ($summary['daily']->isNotEmpty())
                <div class="plot">
                    <canvas id="daily" role="img" aria-label="Grafik nominal harian dalam rupiah"
                        data-series="{{ $summary['daily']->toJson() }}"></canvas>
                </div>
            @else
                <p class="empty">Tidak ada transaksi pada periode ini.</p>
            @endif
        </section>
        <section class="panel">
            <div class="section-title"><h2>Transaksi per kanal</h2><i data-icon="ChartPie"></i></div>
            <div class="breakdown">
                <div class="channel-ring">
                    <canvas id="channels" aria-hidden="true" data-series="{{ $summary['byChannel']->toJson() }}"></canvas>
                    <div><strong>{{ $summary['qty'] }}</strong><span>baris</span></div>
                </div>
                <ul>
                    @foreach (['ON US', 'OFF US', 'MINI ATM'] as $label)
                        <li><span class="dot"></span>{{ $label }} <b>{{ $summary['byChannel']->get($label)?->qty ?? 0 }}</b></li>
                    @endforeach
                </ul>
            </div>
        </section>
    </div>
    @can('transactions.view')
        <section class="panel">
            <div class="section-title">
                <h2>Transaksi terbaru</h2>
                <a class="link" href="{{ route('transaksi', $filter) }}">Lihat semua <i data-icon="ArrowRight"></i></a>
            </div>
            <x-transaction-table :records="$records"/>
        </section>
    @endcan
@endsection
