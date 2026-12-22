@php
    [$label, $tone] = match ($batch->status) {
        'preview' => ['Pratinjau', 'sky'],
        'rejected' => ['Ditolak', 'coral'],
        'published' => ['Terbit', 'green'],
        'withdrawn' => ['Ditarik', 'lilac'],
        default => ['Belum terbit', 'sky'],
    };
@endphp
<x-badge :tone="$tone">{{ $label }}</x-badge>
