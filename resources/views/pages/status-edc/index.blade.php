@extends('layouts.app')
@section('title', 'Status EDC')
@section('subtitle', 'Aktivitas terminal EDC dan Mini ATM selama periode terpilih.')
@section('actions')
    <x-dashboard-back :filter="$filter"/>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches" :search="true" :activity="true"/>
    <section class="panel">
        <div class="section-title">
            <h2>Aktivitas mesin</h2>
            <div class="actions">
                <span class="muted">
                    @if (isset($filter['activity']))
                        {{ $records->total() }} mesin {{ strtolower(\App\Http\Requests\PeriodRequest::ACTIVITIES[$filter['activity']]) }}
                    @else
                        {{ $summary['active'] }} dari {{ $summary['population'] }} mesin bertransaksi
                    @endif
                </span>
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
        <x-data-table class="activity-list" caption="Status aktivitas terminal" :headers="['Terminal', 'Jenis', 'Cabang', 'Merchant', 'Qty', 'Aktivitas']">
            @forelse ($records as $machine)
                <tr>
                    <td><strong>{{ $machine->terminal_code }}</strong></td><td>{{ $machine->type }}</td>
                    <td>{{ $machine->branch }}</td><td>{{ $machine->merchant_name ?: '—' }}</td><td>{{ $machine->qty }}</td>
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
