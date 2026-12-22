@props(['title', 'value', 'icon', 'tone'])
<article class="stat {{ $tone }}">
    <div><i data-icon="{{ $icon }}"></i> {{ $title }}</div>
    <strong>{{ $value }}</strong>
</article>
