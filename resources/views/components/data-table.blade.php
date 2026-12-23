@props(['headers', 'caption'])
<div {{ $attributes->class('table-wrap') }} tabindex="0" role="region" aria-label="{{ $caption }}">
    <table>
        <caption class="sr-only">{{ $caption }}</caption>
        <thead><tr>
            @foreach ($headers as $header)
                <th scope="col">{{ $header }}</th>
            @endforeach
        </tr></thead>
        <tbody>{{ $slot }}</tbody>
    </table>
</div>
