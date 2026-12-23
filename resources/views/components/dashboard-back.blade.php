@props(['filter'])
@can('dashboard.view')
    <a class="link dashboard-back" href="{{ route('dashboard', \Illuminate\Support\Arr::only($filter, ['start', 'end', 'branch', 'channel'])) }}">
        <i data-icon="ArrowLeft"></i> Kembali ke Dashboard
    </a>
@endcan
