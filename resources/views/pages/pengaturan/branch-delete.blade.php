@php($dialogId = 'hapus-cabang-'.$branch->id)
<button type="button" class="button branch-delete" aria-haspopup="dialog" aria-controls="{{ $dialogId }}"
    onclick="document.getElementById(this.getAttribute('aria-controls')).showModal()">
    {{ $label ?? 'Hapus' }}<span class="sr-only"> {{ $branch->code }} · {{ $branch->name }}</span>
</button>
<dialog id="{{ $dialogId }}" class="branch-dialog" aria-labelledby="{{ $dialogId }}-title">
    <h2 id="{{ $dialogId }}-title">{{ $branch->hasUsage() ? 'Cabang belum dapat dihapus' : 'Konfirmasi penghapusan' }}</h2>
    <p class="branch-identity">{{ $branch->code }} · {{ $branch->name }}</p>
    @if ($branch->hasUsage())
        <p>Cabang ini masih terkait dengan {{ $branch->usageSummary() }}.</p>
        @if ($branch->accounts_count)
            <p>Ubah penugasan akun melalui menu Pengguna.</p>
        @endif
        @if ($branch->machines_count || $branch->batches_count)
            <p>Cabang dengan riwayat penempatan mesin atau impor harus dipertahankan agar riwayat tetap utuh.</p>
        @endif
    @else
        <p>Hapus cabang ini secara permanen? Tindakan ini tidak dapat dibatalkan.</p>
    @endif
    <div class="admin-actions">
        <form method="dialog">
            <button type="submit" class="button" autofocus>{{ $branch->hasUsage() ? 'Tutup' : 'Batal' }}</button>
        </form>
        @unless ($branch->hasUsage())
            <form method="post" action="{{ route('pengaturan.cabang.destroy', $branch) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button branch-delete" name="confirm_code" value="{{ $branch->code }}">Ya, hapus cabang</button>
            </form>
        @endunless
    </div>
</dialog>
