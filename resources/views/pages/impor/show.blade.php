@extends('layouts.app')
@section('title', 'Detail impor')
@section('subtitle', 'Periksa hasil validasi dan status publikasi batch.')
@section('actions')
    <div class="admin-actions">
        @can('imports.create')
            <a class="button" href="{{ route('impor') }}">Unggah berkas lain</a>
        @endcan
        @can('imports.history')
            <a class="button" href="{{ route('impor.history') }}">Riwayat impor</a>
        @endcan
    </div>
@endsection
@section('content')
    <x-feedback />
    <section class="panel">
        <div class="section-title">
            <h2 class="wrap-anywhere">{{ ucfirst($batch->source) }} · {{ $batch->reference }}</h2>
            @include('pages.impor.status')
        </div>
        <dl class="grid gap-4 px-5 pb-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['Dibuat' => $batch->created_at, 'Waktu publikasi' => $batch->imported_at, 'Baris data' => $batch->row_count, 'Kesalahan' => $batch->error_count] as $label => $value)
                <div><dt class="muted">{{ $label }}</dt><dd class="font-semibold">{{ $value ?? '—' }}</dd></div>
            @endforeach
        </dl>
    </section>

    @if ($batch->status === 'rejected')
        @if ($batch->source === 'transaksi' && collect($issues)->contains(fn ($issue) => $issue['column'] === 'CABANG' && str_starts_with($issue['reason'], 'Kode cabang belum terdaftar.')))
            <div class="notice error" role="alert" data-import-result>
                <i data-icon="Info"></i>
                <div>
                    <strong>Kode kantor belum tersedia untuk impor transaksi.</strong>
                    <p>Pastikan master mesin yang memuat kantor tersebut sudah berstatus <b>Terbit</b>, lalu unggah ulang transaksi.</p>
                    @can('imports.history')
                        <a class="link mt-2" href="{{ route('impor.history') }}">Buka riwayat impor master <i data-icon="ArrowRight"></i></a>
                    @endcan
                </div>
            </div>
        @else
            <p class="notice error" role="alert" data-import-result>Batch ditolak. Perbaiki berkas sesuai hasil pemeriksaan, lalu unggah kembali. Rekap belum berubah.</p>
        @endif
    @elseif ($batch->status === 'preview' && ! $sample)
        <p class="notice error" role="alert" data-import-result>Pratinjau tidak tersedia. Berkas sumber mungkin berubah atau tidak dapat dibaca. Unggah kembali berkas untuk melanjutkan.</p>
    @elseif ($batch->status === 'preview')
        <p class="notice" data-import-result>
            <i data-icon="Info"></i>
            @if ($batch->source === 'master')
                Master telah lolos pemeriksaan dan menunggu publikasi. Konfirmasi publikasi agar mesin dan kode kantor tersedia untuk impor transaksi.
            @else
                Data transaksi telah lolos pemeriksaan dan menunggu publikasi. Rekap akan diperbarui setelah Administrator mengonfirmasi.
            @endif
        </p>
    @endif

    @if ($issues)
        <section class="panel" data-import-result>
            <div class="section-title">
                <h2>Hasil pemeriksaan</h2>
                <span class="muted">{{ count($issues) }} dari {{ $batch->error_count }} kesalahan</span>
            </div>
            <x-data-table caption="Kesalahan pada berkas" :headers="['Lembar', 'Baris', 'Kolom', 'Alasan']">
                @foreach ($issues as $issue)
                    <tr>
                        <td>{{ $issue['sheet'] }}</td>
                        <td>{{ $issue['row'] ?: '—' }}</td>
                        <td>{{ $issue['column'] }}</td>
                        <td><div class="min-w-56 max-w-xl whitespace-normal wrap-anywhere text-left">{{ $issue['reason'] }}</div></td>
                    </tr>
                @endforeach
            </x-data-table>
        </section>
    @endif

    @if ($batch->status === 'preview' && ! empty($newBranches))
        <details class="panel p-5" data-import-result>
            <summary class="cursor-pointer font-semibold">{{ count($newBranches) }} kode kantor baru akan didaftarkan saat publikasi</summary>
            <p class="muted mt-2">Nama awal mengikuti kode kantor. Perbarui nama resminya melalui Pengaturan Cabang.</p>
            <p class="mt-2 wrap-anywhere">{{ implode(', ', $newBranches) }}</p>
        </details>
    @endif

    @if ($canPublish && $sample && $batch->status === 'preview')
        <form class="admin-actions" action="{{ route('impor.publish', $batch->id) }}" method="post" data-import-publish>
            @csrf
            <button type="submit" class="button primary"><i data-icon="CircleCheck"></i>Konfirmasi dan publikasikan</button>
            <span class="muted">Semua {{ $batch->row_count }} baris dalam batch ini akan dipublikasikan.</span>
        </form>
    @endif

    @if ($sample)
        @php($columns = $columns ?? config('imports.headers.'.$batch->source))
        <section class="panel" data-import-result>
            <div class="section-title"><h2>Pratinjau data</h2><x-badge>{{ count($sample) }} baris contoh</x-badge></div>
            <x-data-table caption="Contoh data setelah normalisasi" :headers="['Lembar', 'Baris', ...array_keys($columns)]">
                @foreach ($sample as $record)
                    <tr>
                        <td>{{ $record['sheet'] }}</td>
                        <td>{{ $record['row'] }}</td>
                        @foreach ($columns as $field)
                            <td>{{ $record['data'][$field] ?? '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </x-data-table>
        </section>
    @endif

    @if ($canRecover && in_array($batch->status, ['published', 'withdrawn'], true))
        @php($withdraw = $batch->status === 'published')
        <details class="panel p-5">
            <summary class="cursor-pointer font-semibold">{{ $withdraw ? 'Tarik batch dari rekap' : 'Pulihkan batch ke rekap' }}</summary>
            <form class="mt-4 space-y-3" method="post" action="{{ route($withdraw ? 'impor.withdraw' : 'impor.restore', $batch->id) }}">
                @csrf
                <p>{{ $withdraw ? 'Data batch ini akan dikeluarkan dari dashboard dan laporan. Riwayat dan data tetap tersimpan.' : 'Data batch ini akan kembali masuk ke dashboard dan laporan setelah lolos pemeriksaan.' }}</p>
                <button type="submit" class="button">{{ $withdraw ? 'Konfirmasi penarikan' : 'Konfirmasi pemulihan' }}</button>
            </form>
        </details>
    @endif
@endsection
