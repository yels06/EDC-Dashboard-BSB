@props(['rows', 'summary'])
<x-data-table caption="Rekap per cabang" :headers="['Kode cabang', 'Cabang', 'Jumlah mesin', 'Bertransaksi', 'Tanpa transaksi', 'Baris transaksi', 'Total nominal']">
    @forelse ($rows as $row)
        <tr>
            <td><strong>{{ $row->branch_code }}</strong></td>
            <td>{{ $row->branch }}</td>
            <td>{{ $row->population }}</td>
            <td>{{ $row->active }}</td>
            <td>{{ $row->inactive }}</td>
            <td>{{ $row->qty }}</td>
            <td>Rp{{ number_format($row->total, 0, ',', '.') }}</td>
        </tr>
    @empty
        <tr><td class="empty" colspan="7">Tidak ada data cabang pada periode dan filter ini.</td></tr>
    @endforelse
    <tr class="total">
        <td colspan="2">Total (mesin unik)</td>
        <td>{{ $summary['population'] }}</td>
        <td>{{ $summary['active'] }}</td>
        <td>{{ $summary['inactive'] }}</td>
        <td>{{ $summary['qty'] }}</td>
        <td>Rp{{ number_format($summary['total'], 0, ',', '.') }}</td>
    </tr>
</x-data-table>
{{ $slot }}
<p class="report-note">Mesin yang berpindah cabang dapat muncul pada lebih dari satu cabang. Total mesin menghitung terminal unik; nominal dan baris transaksi mengikuti cabang pada saat transaksi.</p>
