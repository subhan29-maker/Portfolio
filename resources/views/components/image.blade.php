@props([
    'src' => null,
    'alt' => '',
    'fallback' => 'images/placeholder.svg',
    'loading' => 'lazy',
    'priority' => false,
    'cutout' => false,
])

@php
    $placeholderUrl = \App\Support\MediaUrl::url($fallback, true);
    $resolved = \App\Support\MediaUrl::url(is_string($src) ? $src : null, true, $fallback);
    $isFallback = $resolved === $placeholderUrl || $resolved === null;
    $resolved ??= $placeholderUrl;
@endphp

<img
    src="{{ $resolved }}"
    @unless ($isFallback) data-fallback="{{ $placeholderUrl }}" @endunless
    alt="{{ $alt }}"
    loading="{{ $priority ? 'eager' : $loading }}"
    decoding="{{ $priority ? 'sync' : 'async' }}"
    @if ($priority) fetchpriority="high" @endif
    @if ($cutout) data-cutout="true" @endif
    {{ $attributes->merge(['class' => 'media__image'.($cutout ? ' media__image--cutout' : '')]) }}
>
