@props(['summary'])
<div class="stats">
    <x-stat-card title="Total mesin" :value="$summary['population']" icon="MonitorSmartphone" tone="blue"/>
    <x-stat-card title="Bertransaksi" :value="$summary['active']" icon="CircleCheck" tone="green"/>
    <x-stat-card title="Tanpa transaksi" :value="$summary['inactive']" icon="CirclePause" tone="coral"/>
    <x-stat-card title="Baris transaksi" :value="$summary['qty']" icon="ArrowRightLeft" tone="sky"/>
    <x-stat-card title="Total nominal" :value="'Rp'.number_format($summary['total'], 0, ',', '.')" icon="Banknote" tone="lilac"/>
</div>
