@extends('layouts.app')

@section('title', 'Contact')
@section('meta_description', 'Get in touch with '.$profile['name'].' about a web application, a Laravel feature or a frontend build.')

@section('content')
    <x-page-hero
        :eyebrow="$contactContent['eyebrow'] ?? ''"
        :index="$contactContent['index'] ?? ''"
        :title="$contactContent['title'] ?? ''"
        :lead="$contactContent['lead'] ?? ''"
        :meta="$contactContent['meta'] ?? ''"
    />

    <section class="section">
        <div class="container contact-layout">
            <aside class="contact-aside">
                <div class="contact-panel" data-reveal="left">
                    @if (filled($contactContent['channels_eyebrow'] ?? null))
                        <p class="section-tag">{{ $contactContent['channels_eyebrow'] }}</p>
                    @endif
                    @if (filled($contactContent['channels_title'] ?? null))
                        <h2 class="contact-panel__title" data-split>{{ $contactContent['channels_title'] }}</h2>
                    @endif

                    @include('partials.contact-channels')

                    @if (filled($profile['socials'] ?? []))
                        <div class="contact-panel__socials">
                            @foreach ($profile['socials'] as $social)
                                <a class="tag" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                                    <x-icon :name="$social['icon']" class="icon--sm" />
                                    {{ $social['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if (filled($contactContent['hints_title'] ?? null) || filled($contactContent['hints_items'] ?? []))
                    <div class="contact-hints" data-reveal="left" data-reveal-delay="120">
                        @if (filled($contactContent['hints_title'] ?? null))
                            <h2 class="contact-hints__title" data-split>{{ $contactContent['hints_title'] }}</h2>
                        @endif
                        @if (filled($contactContent['hints_items'] ?? []))
                            <ul class="focus-list">
                                @foreach ($contactContent['hints_items'] as $hint)
                                    <li class="focus-list__item"><x-icon name="check" /><span>{{ $hint }}</span></li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </aside>

            <div class="contact-form-card" data-reveal="right">
                @if (filled($contactContent['form_eyebrow'] ?? null) || filled($contactContent['form_title'] ?? null) || filled($contactContent['form_lead'] ?? null))
                    <header class="contact-form-card__head">
                        @if (filled($contactContent['form_eyebrow'] ?? null))
                            <p class="section-tag">{{ $contactContent['form_eyebrow'] }}</p>
                        @endif
                        @if (filled($contactContent['form_title'] ?? null))
                            <h2 class="contact-form-card__title" data-split>{{ $contactContent['form_title'] }}</h2>
                        @endif
                        @if (filled($contactContent['form_lead'] ?? null))
                            <p class="contact-form-card__lead" data-text-reveal>
                                {{ $contactContent['form_lead'] }}
                            </p>
                        @endif
                    </header>
                @endif

                @include('partials.contact-form')
            </div>
        </div>
    </section>
@endsection
