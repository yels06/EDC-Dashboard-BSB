@extends('layouts.app')
@section('title', 'Riwayat impor')
@section('subtitle', 'Periksa status setiap batch dalam cakupan cabang Anda.')
@section('actions')
    @can('imports.create')
        <a class="button" href="{{ route('impor') }}"><i data-icon="CloudUpload"></i>Unggah berkas</a>
    @endcan
@endsection
@section('content')
    <x-feedback />
    <section class="panel">
        <div class="section-title">
            <h2>Daftar batch</h2>
            <span class="muted">Hanya batch terbit yang masuk ke rekap.</span>
        </div>
        <x-data-table caption="Riwayat batch impor" :headers="['Waktu dibuat', 'Referensi', 'Jenis data', 'Baris', 'Kesalahan', 'Status', 'Tindakan']">
            @forelse ($batches as $batch)
                <tr>
                    <td>{{ $batch->created_at ?? '—' }}</td>
                    <td>{{ $batch->reference }}</td>
                    <td>{{ ucfirst($batch->source) }}</td>
                    <td>{{ $batch->row_count ?? '—' }}</td>
                    <td>{{ $batch->error_count ?? '—' }}</td>
                    <td>@include('pages.impor.status')</td>
                    <td>
                        @if ($batch->can_view)
                            <a class="link justify-end" href="{{ route('impor.show', $batch->id) }}" aria-label="Buka batch {{ $batch->reference }}">Detail <i data-icon="ArrowRight"></i></a>
                        @else
                            —
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">Belum ada batch untuk ditampilkan.</td></tr>
            @endforelse
        </x-data-table>
        {{ $batches->links() }}
    </section>
@endsection
