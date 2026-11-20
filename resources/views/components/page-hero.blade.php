@props([
    'eyebrow' => null,
    'title' => null,
    'lead' => null,
    'index' => null,
    'meta' => null,
])

<section class="page-hero">
    <div class="container">
        <div class="page-hero__top">
            @if (filled($eyebrow))
                <span class="section-tag">{{ $eyebrow }}</span>
            @endif

            @if (filled($index))
                <span class="page-hero__index"><b>{{ $index }}</b> / 05</span>
            @endif
        </div>

        @if (filled($title))
            <h1 class="page-hero__title" data-split>{{ $title }}</h1>
        @endif

        <div class="page-hero__foot">
            @if (filled($lead))
                <p class="page-hero__lead" data-text-reveal>{{ $lead }}</p>
            @endif

            @if (filled($meta))
                <span class="page-hero__meta">
                    <span class="status-dot" aria-hidden="true"></span>
                    {{ $meta }}
                </span>
            @endif
        </div>
    </div>
</section>
