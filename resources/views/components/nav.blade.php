@php
    $isHome = request()->routeIs('home');
    $contactHref = route('home').'#contact';

    // The primary navigation is a single-page index. Every item points at a
    // section on the home page, while the dedicated About, Skills and Contact
    // pages stay published and reachable from the content itself.
    $primaryNavigation = collect((array) $navigation)
        ->map(function (array $item): array {
            $section = $item['section'] ?? null;
            $route = $item['route'] ?? ($item['route_name'] ?? 'home');
            $item['section'] = $section;
            $item['route'] = $route;
            $item['href'] = $item['href'] ?? (filled($section)
                ? route('home').'#'.$section
                : (\Illuminate\Support\Facades\Route::has($route) ? route($route) : route('home')));

            return $item;
        })
        ->values();

    $desktopNavigation = $primaryNavigation
        ->filter(fn (array $item): bool => (bool) ($item['show_desktop'] ?? true))
        ->values()
        ->all();

    $mobileNavigation = $primaryNavigation
        ->filter(fn (array $item): bool => (bool) ($item['show_mobile'] ?? true))
        ->values()
        ->all();
@endphp

<header class="site-header" data-header>
    <div class="site-header__inner">
        <a
            class="brand"
            href="{{ route('home') }}#home"
            aria-label="{{ filled($profile['name'] ?? null) ? $profile['name'].' — home' : 'Home' }}"
            data-magnetic
        >
            <span class="brand__mark" aria-hidden="true">
                <x-brand-mark />
            </span>

            @if (filled($profile['name'] ?? null))
                <span class="brand__name">{{ $profile['name'] }}</span>
            @endif
        </a>

        <nav class="site-nav" aria-label="Primary">
            @foreach ($desktopNavigation as $index => $item)
                @php($active = $isHome
                    ? ($item['section'] ?? null) === 'home'
                    : (blank($item['section'] ?? null) && request()->routeIs($item['route'] ?? '')))
                <a
                    class="nav-link{{ $active ? ' is-active' : '' }}"
                    href="{{ $item['href'] }}"
                    data-section-link
                    @if (filled($item['section'])) data-section="{{ $item['section'] }}" @endif
                    @if ($active) aria-current="location" @endif
                >
                    <span class="nav-link__index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="nav-link__label">
                        <span>{{ $item['label'] }}</span>
                        <span aria-hidden="true">{{ $item['label'] }}</span>
                    </span>
                </a>
            @endforeach
        </nav>

        <div class="site-header__actions">
            <a class="btn btn--accent header-cta" href="{{ $contactHref }}" data-magnetic>
                <span class="btn__label">Let's talk</span>
                <x-icon name="arrow-up-right" class="icon--sm" />
            </a>

            <button
                class="menu-toggle"
                type="button"
                data-menu-toggle
                aria-expanded="false"
                aria-controls="mobile-menu"
                aria-label="Open menu"
            >
                <span class="menu-toggle__lines" aria-hidden="true"><span></span><span></span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu" id="mobile-menu" data-mobile-menu aria-hidden="true" hidden>
    <button class="mobile-menu__close" type="button" data-menu-close aria-label="Close menu">
        <x-icon name="close" />
    </button>

    <nav class="mobile-menu__nav" aria-label="Mobile">
        @foreach ($mobileNavigation as $index => $item)
            @php($active = $isHome
                ? ($item['section'] ?? null) === 'home'
                : (blank($item['section'] ?? null) && request()->routeIs($item['route'] ?? '')))
            <a
                class="mobile-link{{ $active ? ' is-active' : '' }}"
                href="{{ $item['href'] }}"
                style="--i: {{ $index }}"
                data-section-link
                @if (filled($item['section'])) data-section="{{ $item['section'] }}" @endif
                @if ($active) aria-current="location" @endif
            >
                <span class="mobile-link__index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span>{{ $item['label'] }}</span>
                <x-icon name="arrow-up-right" class="mobile-link__arrow icon--sm" />
            </a>
        @endforeach
    </nav>

    <div class="mobile-menu__foot">
        @if (filled($profile['email'] ?? null))
            <a class="mobile-menu__mail" href="mailto:{{ $profile['email'] }}">{{ $profile['email'] }}</a>
        @endif

        <a class="btn btn--accent" href="{{ $contactHref }}">
            <span class="btn__label">Start a conversation</span>
            <x-icon name="arrow-up-right" class="icon--sm" />
        </a>

        @if (filled($profile['socials'] ?? []))
            <div class="mobile-menu__socials">
                @foreach ($profile['socials'] as $social)
                    <a class="tag" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                        <x-icon :name="$social['icon']" class="icon--sm" />
                        {{ $social['label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>
