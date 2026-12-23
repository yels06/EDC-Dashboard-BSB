@props(['filter', 'branches', 'search' => false, 'channel' => true])
@if ($errors->any())
    <div class="notice error" role="alert">{{ $errors->first() }}</div>
@endif
<form class="filter panel" method="get" action="{{ url()->current() }}">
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
