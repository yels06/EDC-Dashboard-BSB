@props(['summary', 'rows' => null])
<x-data-table caption="Rekap harian" :headers="['Tanggal', 'Baris transaksi', 'Total nominal']">
    @forelse ($rows ?? $summary['daily'] as $row)
        <tr>
            <td>{{ \Carbon\Carbon::parse($row->day)->translatedFormat('d F Y') }}</td>
            <td>{{ $row->qty }}</td>
            <td>Rp{{ number_format($row->total, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="3">Tidak ada transaksi pada periode dan filter ini.</td></tr>
    @endforelse
    <tr class="total"><td>Total</td><td>{{ $summary['qty'] }}</td><td>Rp{{ number_format($summary['total'], 0, ',', '.') }}</td></tr>
</x-data-table>
{{ $slot }}
