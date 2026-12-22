@props(['records'])
<x-data-table caption="Rincian transaksi" :headers="['Tanggal dan jam', 'Terminal', 'Merchant', 'Cabang', 'Kanal', 'Nominal']">
    @forelse ($records as $record)
        <tr>
            <td>{{ \Carbon\Carbon::parse($record->local_date)->translatedFormat('d M Y') }} <span class="muted">{{ $record->local_time }}</span></td>
            <td><strong>{{ $record->terminal_code }}</strong></td>
            <td>{{ $record->merchant_name }}</td>
            <td>{{ $record->branch }}</td>
            <td><x-badge :tone="$record->channel === 'MINI ATM' ? 'lilac' : 'sky'">{{ $record->channel }}</x-badge></td>
            <td>Rp{{ number_format($record->nominal, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="6">Tidak ada transaksi yang sesuai dengan filter.</td></tr>
    @endforelse
</x-data-table>
