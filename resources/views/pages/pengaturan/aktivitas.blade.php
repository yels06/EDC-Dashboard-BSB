@extends('layouts.app')
@section('title', 'Riwayat aktivitas')
@section('subtitle', 'Aktivitas akun, cabang dan impor terbaru. Waktu dalam WIB.')
@section('content')
    @include('pages.pengaturan.nav')
    @php
        $labels = [
            'auth.login' => 'Masuk', 'auth.logout' => 'Keluar', 'auth.revoked' => 'Sesi dicabut',
            'user.created' => 'Buat akun', 'user.updated' => 'Ubah akun', 'user.role_changed' => 'Ubah peran',
            'user.scope_changed' => 'Ubah akses cabang', 'user.activated' => 'Aktifkan akun',
            'user.deactivated' => 'Nonaktifkan akun', 'user.password_reset' => 'Atur ulang kata sandi',
            'branch.created' => 'Buat cabang', 'branch.updated' => 'Ubah cabang', 'branch.deleted' => 'Hapus cabang',
            'import.upload' => 'Unggah berkas', 'import.preview' => 'Periksa berkas',
            'import.publish' => 'Publikasi batch', 'import.withdraw' => 'Tarik batch', 'import.restore' => 'Pulihkan batch',
        ];
    @endphp
    <section class="panel">
        <x-data-table caption="Riwayat aktivitas" :headers="['Waktu', 'Pelaku', 'Aktivitas', 'Objek', 'Hasil']">
            @forelse ($logs as $log)
                <tr>
                    <td>{{ $log->created_at }}</td>
                    <td>{{ $log->actor_name ?? 'Tidak teridentifikasi' }} @if ($log->actor_id) · #{{ $log->actor_id }} @endif</td>
                    <td>{{ $labels[$log->action] ?? $log->action }}</td>
                    <td>{{ ['user' => 'Akun', 'branch' => 'Cabang', 'batch' => 'Batch'][$log->subject_type] ?? '—' }}
                        @if ($log->subject_id) #{{ $log->subject_id }} @endif</td>
                    <td><x-badge :tone="$log->result === 'success' ? 'green' : 'coral'">{{ $log->result === 'success' ? 'Berhasil' : 'Gagal' }}</x-badge></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="5">Belum ada aktivitas.</td></tr>
            @endforelse
        </x-data-table>
        {{ $logs->links() }}
    </section>
@endsection
