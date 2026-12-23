@props(['filter', 'branches', 'search' => false, 'channel' => true, 'activity' => false])
@if ($errors->any())
    <div class="notice error" role="alert">{{ $errors->first() }}</div>
@endif
@php
    $start = \Carbon\Carbon::parse($filter['start']);
    $end = \Carbon\Carbon::parse($filter['end']);
    $period = $end->translatedFormat('d M Y');
    if (! $start->isSameDay($end)) {
        $period = $start->translatedFormat($start->year === $end->year ? 'd M' : 'd M Y').' – '.$period;
    }
    $activeFilters = collect([
        $branches[$filter['branch'] ?? ''] ?? null,
        $channel ? ($filter['channel'] ?? null) : null,
        \App\Http\Requests\PeriodRequest::ACTIVITIES[$filter['activity'] ?? ''] ?? null,
        $filter['q'] ?? null,
    ])->filter(fn ($value) => filled($value))->implode(' · ');
@endphp
<div class="panel">
    <button type="button" class="period-toggle" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="period-fields">
        <i data-icon="ListFilter"></i>
        <span>Filter</span>
        <span class="period-summary">
            {{ $period }}
            @if ($activeFilters !== '')
                <small>{{ $activeFilters }}</small>
            @endif
        </span>
        <i data-icon="ChevronDown"></i>
    </button>
    <form id="period-fields" class="filter" method="get" action="{{ url()->current() }}">
        <label>Mulai
            <input type="date" name="start" value="{{ old('start', $filter['start']) }}" required>
        </label>
        <label>Sampai
            <input type="date" name="end" value="{{ old('end', $filter['end']) }}" required>
        </label>
        <label>Cabang
            <select name="branch">
                <option value="">Semua cabang</option>
                @foreach ($branches as $code => $name)
                    <option value="{{ $code }}" @selected((string) ($filter['branch'] ?? '') === (string) $code)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        @if ($channel)
            <label>Kanal
                <select name="channel">
                    <option value="">Semua kanal</option>
                    @foreach (['ON US', 'OFF US', 'MINI ATM'] as $name)
                        <option @selected(($filter['channel'] ?? '') === $name)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
        @elseif (isset($filter['channel']))
            <input type="hidden" name="channel" value="{{ $filter['channel'] }}">
        @endif
        @if ($activity)
            <label>Aktivitas mesin
                <select name="activity">
                    <option value="">Semua mesin</option>
                    @foreach (\App\Http\Requests\PeriodRequest::ACTIVITIES as $key => $label)
                        <option value="{{ $key }}" @selected(($filter['activity'] ?? null) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        @endif
        @if ($search)
            <label class="wide">Cari terminal atau merchant
                <input type="search" name="q" maxlength="80" value="{{ $filter['q'] ?? '' }}" placeholder="Kode atau nama">
            </label>
        @endif
        @if (isset($filter['per_page']) && (int) $filter['per_page'] !== \App\Http\Requests\PeriodRequest::PER_PAGE_OPTIONS[0])
            <input type="hidden" name="per_page" value="{{ (int) $filter['per_page'] }}">
        @endif
        <div class="filter-actions">
            <button type="submit" class="button primary"><i data-icon="ListFilter"></i> Terapkan</button>
            <a href="{{ url()->current() }}" class="button">Reset</a>
        </div>
    </form>
</div>
