@extends('layouts.app')
@section('title', 'Status EDC')
@section('subtitle', 'Aktivitas terminal EDC dan Mini ATM selama periode terpilih.')
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches" :search="true"/>
    <section class="panel">
        <div class="section-title"><h2>Aktivitas mesin</h2><span class="muted">{{ $summary['active'] }} dari {{ $summary['population'] }} mesin bertransaksi</span></div>
        <x-data-table caption="Status aktivitas terminal" :headers="['Terminal', 'Jenis', 'Cabang', 'Merchant', 'Baris', 'Aktivitas']">
            @forelse ($records as $machine)
                <tr>
                    <td><strong>{{ $machine->terminal_code }}</strong></td><td>{{ $machine->type }}</td>
                    <td>{{ $machine->branch }}</td><td>{{ $machine->merchant_name }}</td><td>{{ $machine->qty }}</td>
                    <td><x-badge :tone="$machine->qty ? 'green' : 'coral'">{{ $machine->qty ? 'Bertransaksi' : 'Tanpa transaksi' }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Tidak ada terminal yang sesuai dengan filter.</td></tr>
            @endforelse
        </x-data-table>
        {{ $records->links() }}
    </section>
    <p class="footnote">Mesin tanpa transaksi masih bisa terhubung. Status koneksi memerlukan sumber data tersendiri.</p>
@endsection
