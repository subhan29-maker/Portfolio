@php
    // Inline Blade sections are escaped when they are defined, so decode them
    // before composing the final escaped title and description.
    $pageTitle = trim(html_entity_decode(View::yieldContent('title'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $identity = trim(implode(' — ', array_filter([
        trim((string) ($profile['name'] ?? '')),
        trim((string) ($profile['role'] ?? '')),
    ])));
    $documentTitle = $pageTitle !== ''
        ? trim($pageTitle.' — '.($profile['name'] ?? ''), ' —')
        : ($identity !== '' ? $identity : 'Portfolio');
    $description = trim(html_entity_decode(View::yieldContent('meta_description'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $photo = (string) ($profile['photo_original'] ?? $profile['photo'] ?? '');
    $ogImage = str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')
        ? $photo
        : asset($photo !== '' ? $photo : 'images/placeholder.svg');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#05060a">
    <meta name="color-scheme" content="dark">

    <title>{{ $documentTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="author" content="{{ $profile['name'] }}">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $profile['name'] }}">
    <meta property="og:title" content="{{ $documentTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $profile['photo_alt'] ?? '' }}">
    <meta property="og:locale" content="en_GB">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $documentTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.seo-json-ld')

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var root = document.documentElement;
            root.classList.remove('no-js');
            root.classList.add('js');

            // If a bundle or decorative module stalls, always expose the page.
            // When the reveal module is already running, unlock the page but
            // keep the reveal styles intact so the scroll animations still play.
            window.setTimeout(function () {
                var revealReady = root.dataset.revealReady === 'true';

                if (revealReady && !root.classList.contains('is-locked')) { return; }

                root.classList.add('is-ready');
                root.classList.remove('is-locked', 'is-arriving');

                if (revealReady) {
                    root.classList.remove('reveal-fallback', 'reveal-none');
                } else {
                    root.classList.add('reveal-fallback', 'reveal-none');
                }
                var body = document.body;
                if (body) { body.classList.remove('is-locked'); body.style.overflow = ''; }
                var loader = document.querySelector('[data-loader]');
                if (loader) { loader.style.display = 'none'; loader.remove(); }
                var curtain = document.querySelector('[data-curtain]');
                if (curtain) { curtain.style.display = 'none'; }
                try { sessionStorage.setItem('subhan:intro', '1'); } catch (e) {}
                document.dispatchEvent(new CustomEvent('intro:done'));
                document.dispatchEvent(new CustomEvent('portfolio:ready'));
            }, 4500);
        })();
    </script>

    <noscript>
        <style nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            .loader,
            .page-curtain,
            .route-progress,
            .warp-field,
            .site-bg__grid { display: none !important; }
        </style>
    </noscript>
</head>
<body class="site">
    <a class="skip-link" href="#main">Skip to main content</a>

    <x-preloader />

    <div class="page-curtain" data-curtain aria-hidden="true"></div>

    <div class="route-progress" data-route-progress aria-hidden="true">
        <span class="route-progress__bar" data-route-progress-bar></span>
    </div>

    <div class="site-bg" aria-hidden="true">
        <span class="site-bg__grid"></span>
        <span class="site-bg__glow site-bg__glow--a"></span>
        <span class="site-bg__glow site-bg__glow--b"></span>
    </div>

    {{-- One shared Warp Field renderer behind every public page. --}}
    <div
        class="warp-field"
        data-warp-field
        data-variant="streaks"
        data-speed="15"
        data-streak-opacity="0.60"
        data-tile-opacity="0.90"
        data-fov="75"
        data-hue="0"
        data-saturation="1"
        data-brightness="1"
        aria-hidden="true"
    ></div>

    <x-nav />

    <main id="main" class="site-main">
        @yield('content')
    </main>

    <x-footer />
</body>
</html>
