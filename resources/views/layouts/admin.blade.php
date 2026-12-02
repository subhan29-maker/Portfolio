<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#05060a">
    <meta name="color-scheme" content="dark">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Dashboard') — {{ $profile['name'] }}</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        (function () {
            var root = document.documentElement;
            root.classList.remove('no-js');
            root.classList.add('js');
        })();
    </script>
</head>
<body
    class="admin-body"
    @if (session('saved')) data-save-success @endif
    @if ($errors->any()) data-save-error @endif
>
    <a class="skip-link" href="#main">Skip to main content</a>

    <div class="admin-shell" data-admin-shell>
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Administration">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <span class="admin-brand__mark" aria-hidden="true"><x-brand-mark /></span>
                <span>
                    <span class="admin-brand__name">{{ strtoupper($profile['name']) }}</span>
                    <span class="admin-brand__meta">Private studio</span>
                </span>
            </a>

            <nav class="admin-nav" aria-label="Dashboard">
                <x-admin.nav-link :href="route('admin.dashboard')" icon="grid" :active="request()->routeIs('admin.dashboard')">
                    Overview
                </x-admin.nav-link>

                <span class="admin-nav__label">Portfolio content</span>

                <x-admin.nav-link :href="route('admin.home.edit')" icon="sparkle" :active="request()->routeIs('admin.home.*')">
                    Home / Hero
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.about.edit')" icon="info" :active="request()->routeIs('admin.about.*')">
                    About
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.skills.index')" icon="layers" :active="request()->routeIs('admin.skills.*', 'admin.skill-categories.*')">
                    Skills
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.experience.index')" icon="briefcase" :active="request()->routeIs('admin.experience.*')">
                    Experience
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.technologies.index')" icon="zap" :active="request()->routeIs('admin.technologies.*')">
                    Floating objects
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.projects.index')" icon="code" :active="request()->routeIs('admin.projects.*')">
                    Projects
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.media.index')" icon="image" :active="request()->routeIs('admin.media.*')">
                    Media library
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.navigation.index')" icon="route" :active="request()->routeIs('admin.navigation.*')">
                    Navigation
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.contact.edit')" icon="mail" :active="request()->routeIs('admin.contact.*')">
                    Contact
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.footer.edit')" icon="layout" :active="request()->routeIs('admin.footer.*')">
                    Footer
                </x-admin.nav-link>

                <x-admin.nav-link :href="route('admin.profile.edit')" icon="user" :active="request()->routeIs('admin.profile.*')">
                    Profile settings
                </x-admin.nav-link>

                <span class="admin-nav__label">Inbox</span>

                <x-admin.nav-link :href="route('admin.messages.index')" icon="inbox" :active="request()->routeIs('admin.messages.*')">
                    Messages
                    @php
                        $navUnread = \App\Models\ContactMessage::query()->whereNull('read_at')->count();
                    @endphp
                    @if ($navUnread > 0)
                        <span class="badge badge--warning">{{ $navUnread }}</span>
                    @endif
                </x-admin.nav-link>

                <span class="admin-nav__label">Live environment</span>

                <x-admin.nav-link :href="route('home')" icon="external-link" target="_blank" rel="noopener">
                    Open website
                </x-admin.nav-link>
            </nav>

            <div class="admin-sidebar__foot">
                <div class="admin-sidebar__who">
                    <span class="admin-sidebar__avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    <div class="admin-sidebar__meta-stack">
                        <span class="admin-sidebar__name">{{ str(auth()->user()->name)->before(' ') }}</span>
                        <span class="admin-sidebar__email" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn--ghost btn--sm" type="submit">
                        <x-icon name="log-out" class="icon--sm" />
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button
                    class="btn btn--ghost btn--sm admin-topbar__toggle"
                    type="button"
                    data-nav-toggle
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                >
                    <x-icon name="menu" />
                    <span class="sr-only">Menu</span>
                </button>

                <h1 class="admin-topbar__title">@yield('title', 'Dashboard')</h1>

                <div class="admin-topbar__actions">
                    @yield('actions')
                </div>
            </header>

            <main id="main" class="admin-content">
                <x-admin.flash />

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
