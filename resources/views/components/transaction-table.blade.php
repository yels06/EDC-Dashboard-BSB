@props(['records'])
<x-data-table class="transaction-list" caption="Rincian transaksi" :headers="['Tanggal dan jam', 'Terminal', 'Merchant', 'Cabang', 'Kanal', 'Nominal']">
    @forelse ($records as $record)
        @php
            $rawTime = preg_replace('/\D/', '', (string) $record->local_time);
            $timeDisplay = strlen($rawTime) > 0 && strlen($rawTime) <= 6
                ? implode(':', str_split(str_pad($rawTime, 6, '0', STR_PAD_LEFT), 2))
                : $record->local_time;
        @endphp
        <tr>
            <td>{{ \Carbon\Carbon::parse($record->local_date)->translatedFormat('d M Y') }} <span class="muted">{{ $timeDisplay }}</span></td>
            <td><strong>{{ $record->terminal_code }}</strong></td>
            <td>{{ $record->merchant_name ?: '—' }}</td>
            <td>{{ $record->branch }}</td>
            <td>
                <x-badge :tone="$record->channel === 'MINI ATM' ? 'lilac' : 'sky'">{{ $record->channel }}</x-badge>
                @if ($record->pcode !== null || $record->respcode !== null)
                    <div class="muted" style="font-size:.76rem;margin-top:2px;">
                        @if ($record->pcode !== null) PCODE {{ $record->pcode }} @endif
                        @if ($record->respcode !== null) · RC {{ $record->respcode }} @endif
                    </div>
                @endif
            </td>
            <td>Rp{{ number_format($record->nominal, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="6">Tidak ada transaksi yang sesuai dengan filter.</td></tr>
    @endforelse
</x-data-table>
