@props([
    'as' => 'h2',
    'text' => null,
    'delay' => 0,
    'reveal' => true,
])

@php
    $tag = in_array($as, ['h1', 'h2', 'h3', 'h4', 'p', 'span', 'div'], true) ? $as : 'h2';
@endphp

<{{ $tag }}
    {{ $attributes->merge(['class' => 'reveal-text']) }}
    @if ($reveal) data-split data-reveal-delay="{{ $delay }}" @endif
>{{ $text ?? $slot }}</{{ $tag }}>
