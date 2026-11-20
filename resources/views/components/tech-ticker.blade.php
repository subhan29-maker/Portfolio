@props(['technologies' => []])

@php
    $items = array_values(array_filter($technologies));
    $accessibleList = implode(', ', $items);
@endphp

<section class="tech-strip" aria-label="Technologies I work with">
    <div class="marquee" aria-hidden="true" style="--marquee-gap: clamp(26px, 3.4vw, 52px);">
        <div class="marquee__track">
            @for ($copy = 0; $copy < 2; $copy++)
                <div class="marquee__group">
                    @foreach ($items as $technology)
                        <span class="tech-strip__item">{{ $technology }}</span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>

    <p class="sr-only">Technologies I work with: {{ $accessibleList }}</p>
</section>
