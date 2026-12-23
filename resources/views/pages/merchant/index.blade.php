@extends('layouts.app')
@section('title', 'Merchant')
@section('subtitle', 'Nama merchant dan penempatan terminal berdasarkan data master.')
@section('actions')
    <x-dashboard-back :filter="$filter"/>
@endsection
@section('content')
    <x-period-filter :filter="$filter" :branches="$branches" :search="true" :channel="false"/>
    <section class="panel">
        <div class="section-title">
            <h2>Daftar terminal</h2>
            <div class="actions">
                <span class="muted">{{ $summary['merchantCount'] }} nama merchant unik · {{ $records->total() }} terminal</span>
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
        <x-data-table caption="Merchant per terminal" :headers="['Nama merchant', 'Terminal', 'Jenis', 'Cabang']">
            @forelse ($records as $machine)
                <tr><td><b>{{ filled($machine->merchant_name) ? $machine->merchant_name : '—' }}</b></td><td>{{ $machine->terminal_code }}</td><td>{{ $machine->type }}</td><td>{{ $machine->branch }}</td></tr>
            @empty
                <tr><td colspan="4" class="empty">Tidak ada merchant yang sesuai.</td></tr>
            @endforelse
        </x-data-table>
        {{ $records->links() }}
    </section>
    <p class="footnote">Setiap baris mewakili satu terminal. Total merchant menghitung setiap nama satu kali, meski dipakai beberapa terminal. Nama kosong diabaikan.</p>
@endsection
