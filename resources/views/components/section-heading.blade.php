@props([
    'eyebrow' => null,
    'title' => null,
    'lead' => null,
    'align' => 'start',
    'level' => 2,
    'reveal' => true,
])

<div {{ $attributes->merge(['class' => 'section-head section-head--'.$align]) }}>
    <div class="section-head__copy">
        @if (filled($eyebrow))
            <p class="section-tag" @if ($reveal) data-reveal="up" @endif>{{ $eyebrow }}</p>
        @endif

        @if (filled($title))
            <h{{ $level }} class="section-head__title" @if ($reveal) data-split @endif>{{ $title }}</h{{ $level }}>
        @endif

        @if (filled($lead))
            <p class="section-head__lead" @if ($reveal) data-text-reveal data-reveal-delay="120" @endif>{{ $lead }}</p>
        @endif
    </div>

    @if (trim((string) $slot) !== '')
        <div class="section-head__side" @if ($reveal) data-reveal="up" data-reveal-delay="180" @endif>
            {{ $slot }}
        </div>
    @endif
</div>
