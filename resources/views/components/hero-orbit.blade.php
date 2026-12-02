@props(['featuredCount'])

@php
    $heroChips = array_slice($technologies, 0, 3);
    $floatingObjects = $floatingItems ?? [];
    $technologyCount = count($technologies);
    $photoIsCutout = (bool) ($profile['photo_is_cutout'] ?? false);
    $primaryLabel = (string) ($profile['hero_primary_label'] ?? '');
    $primaryHref = \App\Support\PortfolioContent::targetUrl($profile['hero_primary_target'] ?? 'projects');
    $secondaryLabel = (string) ($profile['hero_secondary_label'] ?? '');
    $secondaryHref = \App\Support\PortfolioContent::targetUrl($profile['hero_secondary_target'] ?? 'contact');
    $visualLabel = filled($profile['photo_alt'] ?? null)
        ? $profile['photo_alt'].' and animated 3D artwork'
        : 'Animated 3D artwork';
@endphp

<section class="hero hero--orbit" id="home" aria-labelledby="hero-title">
    <span class="hero__ambient hero__ambient--one" aria-hidden="true"></span>
    <span class="hero__ambient hero__ambient--two" aria-hidden="true"></span>

    <div class="container hero__inner">
        <div class="hero__copy">
            @if (filled($profile['hero_label'] ?? null) || filled($profile['availability'] ?? null))
                <p class="hero__eyebrow">
                    <span class="hero__eyebrow-mark" aria-hidden="true"></span>
                    @if (filled($profile['hero_label'] ?? null))
                        <span>{{ $profile['hero_label'] }}</span>
                    @endif
                    @if (filled($profile['availability'] ?? null))
                        @if (filled($profile['hero_label'] ?? null))
                            <span class="hero__eyebrow-divider" aria-hidden="true"></span>
                        @endif
                        <span class="hero__availability">
                            <span class="status-dot" aria-hidden="true"></span>
                            {{ $profile['availability'] }}
                        </span>
                    @endif
                </p>
            @endif

            @if (filled($profile['name'] ?? null) || filled($profile['role'] ?? null))
                <h1 class="hero__title" id="hero-title">
                    @if (filled($profile['name'] ?? null))
                        <span class="hero__name" data-split>{{ $profile['name'] }}</span>
                    @endif
                    @if (filled($profile['role'] ?? null))
                        <span class="hero__role" data-split>{{ $profile['role'] }}</span>
                    @endif
                </h1>
            @endif

            @if (filled($profile['hero_headline'] ?? null) && ($profile['hero_headline'] ?? null) !== ($profile['role'] ?? null))
                <p class="hero__headline" data-text-reveal>{{ $profile['hero_headline'] }}</p>
            @endif

            @if (filled($profile['hero_lead'] ?? null))
                <p class="hero__lead" data-text-reveal>{{ $profile['hero_lead'] }}</p>
            @endif

            @if (filled($primaryLabel) || filled($secondaryLabel))
                <div class="hero__actions">
                    @if (filled($primaryLabel))
                        <a class="btn btn--accent btn--lg hero__primary" href="{{ $primaryHref }}" data-magnetic>
                            <span class="btn__label">{{ $primaryLabel }}</span>
                            <x-icon name="arrow-right" />
                        </a>
                    @endif
                    @if (filled($secondaryLabel))
                        <a class="hero__secondary" href="{{ $secondaryHref }}">
                            <span>{{ $secondaryLabel }}</span>
                            <x-icon name="arrow-up-right" class="icon--sm" />
                        </a>
                    @endif
                </div>
            @endif

            @if ($technologies !== [])
                <ul class="hero__micro" aria-label="Core technologies">
                    @foreach (array_slice($technologies, 0, 4) as $technology)
                        <li class="tag">{{ $technology }}</li>
                    @endforeach
                </ul>
            @endif

            @if (filled($profile['socials'] ?? []))
                <ul class="hero__socials" aria-label="Elsewhere">
                    @foreach ($profile['socials'] as $social)
                        <li>
                            <a class="hero__social" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                                <x-icon :name="$social['icon']" class="icon--sm" />
                                <span>{{ $social['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <aside class="hero__visual" aria-label="{{ $visualLabel }}">
            <div class="hero__scene" data-hero-scene aria-hidden="true">
                <span class="hero__scene-fallback-core"></span>
                <span class="hero__scene-fallback-ring hero__scene-fallback-ring--one"></span>
                <span class="hero__scene-fallback-ring hero__scene-fallback-ring--two"></span>
            </div>

            <span class="hero__orbit hero__orbit--one" aria-hidden="true"><i></i></span>
            <span class="hero__orbit hero__orbit--two" aria-hidden="true"><i></i></span>
            <span class="hero__orbit hero__orbit--three" aria-hidden="true"><i></i></span>

            <figure class="hero__portrait{{ $photoIsCutout ? ' hero__portrait--cutout' : '' }}" data-tilt="4">
                <span class="hero__portrait-shine" aria-hidden="true"></span>
                <x-image
                    :src="$profile['photo']"
                    :alt="$profile['photo_alt']"
                    fallback="images/profile/profile-placeholder.svg"
                    :priority="true"
                    :cutout="$photoIsCutout"
                />
                @if (filled($profile['name'] ?? null) || filled($profile['role'] ?? null))
                    <figcaption class="hero__portrait-caption">
                        @if (filled($profile['name'] ?? null))
                            <span class="hero__portrait-status"><span class="status-dot" aria-hidden="true"></span>{{ $profile['name'] }}</span>
                        @endif
                        @if (filled($profile['role'] ?? null))
                            <span>{{ $profile['role'] }}</span>
                        @endif
                    </figcaption>
                @endif
            </figure>

            @if ($floatingObjects !== [])
                @foreach ($floatingObjects as $object)
                    @php
                        $objectLink = $object['link'] ?? null;
                        $objectImage = $object['image'] ?? null;
                    @endphp

                    @if (filled($objectLink))
                        <a
                            class="hero__float hero__float--{{ $object['size'] ?? 'md' }} hero__float--{{ $object['animation'] ?? 'float' }}"
                            style="--float-x: {{ (int) ($object['position_x'] ?? 50) }}%; --float-y: {{ (int) ($object['position_y'] ?? 50) }}%; --float-delay: {{ (int) ($object['animation_delay'] ?? 0) }}ms;"
                            href="{{ $objectLink }}"
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            @include('components.partials.floating-object-content', ['object' => $object, 'objectImage' => $objectImage])
                        </a>
                    @else
                        <span
                            class="hero__float hero__float--{{ $object['size'] ?? 'md' }} hero__float--{{ $object['animation'] ?? 'float' }}"
                            style="--float-x: {{ (int) ($object['position_x'] ?? 50) }}%; --float-y: {{ (int) ($object['position_y'] ?? 50) }}%; --float-delay: {{ (int) ($object['animation_delay'] ?? 0) }}ms;"
                            aria-hidden="true"
                        >
                            @include('components.partials.floating-object-content', ['object' => $object, 'objectImage' => $objectImage])
                        </span>
                    @endif
                @endforeach
            @else
                @foreach ($heroChips as $chipIndex => $chip)
                    <span class="hero__chip hero__chip--{{ ['a', 'b', 'c'][$chipIndex] ?? 'c' }}">
                        <span class="hero__chip-dot" aria-hidden="true"></span>{{ $chip }}
                    </span>
                @endforeach
            @endif

            <span class="hero__visual-coordinate" aria-hidden="true">S / {{ str_pad((string) $technologyCount, 2, '0', STR_PAD_LEFT) }}</span>
            @if (filled($profile['role'] ?? null))
                <span class="hero__visual-label" aria-hidden="true">{{ $profile['role'] }}</span>
            @endif
        </aside>
    </div>

    <div class="container hero__foot">
        <a class="hero__scroll" href="#skills">
            <span class="hero__scroll-icon" aria-hidden="true"><x-icon name="arrow-down" class="icon--sm" /></span>
            <span>Scroll to explore</span>
        </a>
        <div class="hero__foot-meta" aria-label="Portfolio overview">
            <span><b>{{ str_pad((string) $featuredCount, 2, '0', STR_PAD_LEFT) }}</b> selected projects</span>
            <span class="hero__foot-separator" aria-hidden="true"></span>
            <span><b>{{ str_pad((string) $technologyCount, 2, '0', STR_PAD_LEFT) }}</b> tools in use</span>
        </div>
        <span class="hero__foot-index" aria-hidden="true">01 — 06</span>
    </div>
</section>
