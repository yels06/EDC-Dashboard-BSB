@props(['title', 'value', 'icon', 'tone', 'href' => null])
@if ($href)
    <a class="stat {{ $tone }}" href="{{ $href }}">
@else
    <article class="stat {{ $tone }}">
@endif
    <div><i data-icon="{{ $icon }}"></i> {{ $title }}</div>
    <strong>{{ $value }}</strong>
@if ($href)
    </a>
@else
    </article>
@endif
