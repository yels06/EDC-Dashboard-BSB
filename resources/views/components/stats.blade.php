@props(['summary', 'filter' => null])
@php
    $machines = $filter !== null && auth()->user()->can('machines.view');
    $merchants = $filter !== null && auth()->user()->can('merchants.view');
    $transactions = $filter !== null && auth()->user()->can('transactions.view');
    $reports = $filter !== null && auth()->user()->can('reports.view');
    $amount = 'Rp'.number_format($summary['total'], 0, ',', '.');
@endphp
<div @class(['stats', 'stats-dashboard' => isset($summary['merchantCount'])]) style="--amount-length: {{ strlen($amount) }}">
    <x-stat-card title="Total mesin" :value="$summary['population']" icon="MonitorSmartphone" tone="blue"
        :href="$machines ? route('status-edc', $filter) : null"/>
    <x-stat-card title="Bertransaksi" :value="$summary['active']" icon="CircleCheck" tone="green"
        :href="$machines ? route('status-edc', ['activity' => 'active'] + $filter) : null"/>
    <x-stat-card title="Tanpa transaksi" :value="$summary['inactive']" icon="CirclePause" tone="coral"
        :href="$machines ? route('status-edc', ['activity' => 'inactive'] + $filter) : null"/>
    @isset($summary['merchantCount'])
        <x-stat-card title="Total merchant" :value="$summary['merchantCount']" icon="Store" tone="amber"
            :href="$merchants ? route('merchant', $filter) : null"/>
    @endisset
    <x-stat-card title="Baris transaksi" :value="$summary['qty']" icon="ArrowRightLeft" tone="sky"
        :href="$transactions ? route('transaksi', $filter) : null"/>
    <x-stat-card title="Total nominal" :value="$amount" icon="Banknote" tone="lilac"
        :href="$reports ? route('laporan', $filter).'#rekap-harian' : null"/>
</div>
