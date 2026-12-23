@props(['rows', 'summary'])
<x-data-table caption="Rekap per mesin" :headers="['Kode terminal', 'Jenis', 'Merchant', 'Cabang', 'Status aktivitas', 'Baris transaksi', 'Total nominal']">
    @forelse ($rows as $row)
        <tr>
            <td><strong>{{ $row->terminal_code }}</strong></td>
            <td>{{ $row->type }}</td>
            <td>{{ $row->merchant_name ?? '—' }}</td>
            <td>{{ $row->branch }} <span class="muted">({{ $row->branch_code }})</span></td>
            <td>
                @if ((int) $row->qty > 0)
                    <x-badge tone="green">Bertransaksi</x-badge>
                @else
                    <x-badge tone="coral">Tanpa transaksi</x-badge>
                @endif
            </td>
            <td>{{ $row->qty }}</td>
            <td>Rp{{ number_format($row->total, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="7">Tidak ada mesin pada periode dan filter ini.</td></tr>
    @endforelse
    <tr class="total">
        <td colspan="5">Total</td>
        <td>{{ $summary['qty'] }}</td>
        <td>Rp{{ number_format($summary['total'], 0, ',', '.') }}</td>
    </tr>
</x-data-table>
{{ $slot }}
<p class="report-note">Cabang dan merchant menampilkan snapshot terakhir yang sesuai filter. Nominal mencakup seluruh transaksi terminal dalam periode dan cakupan filter.</p>
