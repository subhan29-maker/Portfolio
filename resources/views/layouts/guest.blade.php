<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#05060a">
    <meta name="color-scheme" content="dark">

    <title>@yield('title') — {{ $profile['name'] }}</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.documentElement.classList.add('js');
    </script>
</head>
<body class="admin-guest-body">
    <main class="admin-guest">
        <aside class="admin-guest__aside" aria-label="Portfolio administration">
            <a class="admin-guest__brand" href="{{ route('home') }}">
                <span class="admin-brand__mark" aria-hidden="true"><x-brand-mark /></span>
                <span class="admin-guest__brand-text">
                    <span class="admin-guest__brand-name">{{ strtoupper($profile['name']) }}</span>
                    <span class="admin-guest__brand-meta">Private studio</span>
                </span>
            </a>

            <div class="admin-guest__statement">
                <p class="section-tag">Administration</p>
                <h2 class="admin-guest__title">
                    The quiet side of the <em>portfolio</em>.
                </h2>
                <p>
                    Projects, messages and the words that appear on the public site are edited here.
                    No visitors, no noise — just the work.
                </p>
            </div>

            <div>
                <div class="admin-guest__chips">
                    <span class="tag">Portfolio</span>
                    <span class="tag">Projects</span>
                    <span class="tag">Inbox</span>
                </div>

                <p class="admin-guest__foot" style="margin-top: 18px;">
                    <span class="status-dot" aria-hidden="true"></span>
                    Private access only
                </p>
            </div>
        </aside>

        <div class="admin-guest__panel">
            <div class="admin-guest__card">
                @yield('content')
            </div>
        </div>
    </main>
</body>
</html>
