@extends('layouts.app')

@section('title', 'About')
@section('meta_description', 'About '.$profile['name'].': a full-stack developer with two years of practical experience building Laravel applications and responsive interfaces.')

@section('content')
    @php
        $photoIsCutout = (bool) ($profile['photo_is_cutout'] ?? false);
    @endphp

    <x-page-hero
        :eyebrow="$aboutContent['eyebrow'] ?? ''"
        :index="$aboutContent['index'] ?? ''"
        :title="$aboutContent['title'] ?? ''"
        :lead="$aboutContent['lead'] ?? ''"
        :meta="$aboutContent['meta'] ?? ''"
    />

    <section class="section">
        <div class="container story-grid">
            <div class="story-portrait" data-reveal="left">
                <figure class="story-portrait__frame{{ $photoIsCutout ? ' story-portrait__frame--cutout' : '' }}">
                    <x-image
                        :src="$profile['photo']"
                        :alt="$profile['photo_alt']"
                        fallback="images/profile/profile-placeholder.svg"
                        :cutout="$photoIsCutout"
                    />
                </figure>

                @if (filled($profile['name']) || filled($profile['role']))
                    <div class="story-portrait__caption">
                        <span>
                            {{ $profile['name'] }}
                            @if (filled($profile['name']) && filled($profile['role'])) — @endif
                            {{ $profile['role'] }}
                        </span>
                        <span class="status-dot" aria-hidden="true"></span>
                    </div>
                @endif
            </div>

            <div class="story-copy">
                @if (filled($aboutContent['story_eyebrow'] ?? null))
                    <p class="section-tag" data-reveal="up">{{ $aboutContent['story_eyebrow'] }}</p>
                @endif

                @if (filled($aboutContent['story_title'] ?? null))
                    <h2 class="story-copy__title" data-split>
                        {{ $aboutContent['story_title'] }}
                    </h2>
                @endif

                @if (filled($aboutContent['story_paragraphs'] ?? []))
                    <div class="story-copy__text">
                        @foreach ($aboutContent['story_paragraphs'] as $paragraph)
                            <p data-text-reveal @if ($loop->index > 0) data-reveal-delay="{{ min($loop->index * 80, 240) }}" @endif>
                                {{ $paragraph }}
                            </p>
                        @endforeach
                    </div>
                @endif

                @if (filled($aboutContent['facts'] ?? []) || filled($aboutContent['education'] ?? null) || filled($aboutContent['courses'] ?? []) || filled($profile['location'] ?? null))
                    <dl class="fact-grid">
                        @foreach (($aboutContent['facts'] ?? []) as $fact)
                            <div class="fact-grid__row">
                                <dt class="fact-grid__term">{{ $fact['label'] ?? '' }}</dt>
                                <dd class="fact-grid__value">{{ $fact['value'] ?? '' }}</dd>
                            </div>
                        @endforeach

                        @if (filled($aboutContent['education'] ?? null))
                            <div class="fact-grid__row">
                                <dt class="fact-grid__term">Education</dt>
                                <dd class="fact-grid__value">{{ $aboutContent['education'] }}</dd>
                            </div>
                        @endif

                        @if (filled($aboutContent['courses'] ?? []))
                            <div class="fact-grid__row">
                                <dt class="fact-grid__term">Courses</dt>
                                <dd class="fact-grid__value">{{ implode(', ', $aboutContent['courses']) }}</dd>
                            </div>
                        @endif

                        @if (filled($profile['location'] ?? null))
                            <div class="fact-grid__row">
                                <dt class="fact-grid__term">Based in</dt>
                                <dd class="fact-grid__value">{{ $profile['location'] }}</dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </div>
        </div>
    </section>

    @if ($experiences !== [] || filled($aboutContent['journey_eyebrow'] ?? null) || filled($aboutContent['journey_title'] ?? null) || filled($aboutContent['journey_lead'] ?? null) || filled($aboutContent['journey_link_label'] ?? null))
        <section class="section section--line">
            <div class="container journey__grid">
                @if (filled($aboutContent['journey_eyebrow'] ?? null) || filled($aboutContent['journey_title'] ?? null) || filled($aboutContent['journey_lead'] ?? null) || filled($aboutContent['journey_link_label'] ?? null))
                    <div class="journey__head">
                        @if (filled($aboutContent['journey_eyebrow'] ?? null))
                            <p class="section-tag" data-reveal="up">{{ $aboutContent['journey_eyebrow'] }}</p>
                        @endif
                        @if (filled($aboutContent['journey_title'] ?? null))
                            <h2 class="journey__title" data-split>{{ $aboutContent['journey_title'] }}</h2>
                        @endif
                        @if (filled($aboutContent['journey_lead'] ?? null))
                            <p class="journey__lead" data-text-reveal>
                                {{ $aboutContent['journey_lead'] }}
                            </p>
                        @endif
                        @if (filled($aboutContent['journey_link_label'] ?? null))
                            <a class="link-arrow" href="{{ route('projects.index') }}" data-reveal="up">
                                {{ $aboutContent['journey_link_label'] }}
                                <x-icon name="arrow-up-right" class="icon--sm" />
                            </a>
                        @endif
                    </div>
                @endif

                @if ($experiences !== [])
                    <ol class="timeline">
                        @foreach ($experiences as $index => $experience)
                            <li class="timeline__item" data-reveal="up" @if ($index > 0) data-reveal-delay="{{ min($index * 120, 360) }}" @endif>
                                <span class="timeline__marker" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="timeline__body">
                                    @if (filled($experience['step']) || filled($experience['company']) || filled($experience['period']))
                                        <p class="timeline__step">
                                            {{ $experience['step'] }}
                                            @if (filled($experience['company']))
                                                <span>· {{ $experience['company'] }}</span>
                                            @endif
                                            @if (filled($experience['period']))
                                                <span>· {{ $experience['period'] }}</span>
                                            @endif
                                        </p>
                                    @endif
                                    @if (filled($experience['title']))
                                        <h3 class="timeline__title" data-split>{{ $experience['title'] }}</h3>
                                    @endif
                                    @if (filled($experience['description']))
                                        <p class="timeline__text" data-text-reveal>
                                            {{ $experience['description'] }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    @endif

    @if (filled($aboutContent['principles_eyebrow'] ?? null) || filled($aboutContent['principles_title'] ?? null) || filled($aboutContent['principles_lead'] ?? null) || filled($aboutContent['principles'] ?? []))
        <section class="section">
            <div class="container">
                <x-section-heading
                    :eyebrow="$aboutContent['principles_eyebrow'] ?? ''"
                    :title="$aboutContent['principles_title'] ?? ''"
                    :lead="$aboutContent['principles_lead'] ?? ''"
                />

                @php
                    $principleIcons = ['code', 'layout', 'layers', 'shield', 'zap', 'target'];
                    $principles = $aboutContent['principles'] ?? [];
                @endphp

                @if ($principles !== [])
                    <ul class="principle-list">
                        @foreach ($principles as $index => $principle)
                            <li class="principle" data-reveal="up" data-reveal-delay="{{ min($index * 60, 360) }}">
                                <span class="principle__num" aria-hidden="true">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="principle__body">
                                    <h3 class="principle__title" data-split>{{ $principle['title'] ?? '' }}</h3>
                                    <p class="principle__text" data-text-reveal>{{ $principle['text'] ?? '' }}</p>
                                </div>
                                <span class="principle__icon" aria-hidden="true">
                                    <x-icon :name="$principleIcons[$index] ?? 'sparkle'" />
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    @if (filled($aboutContent['focus_eyebrow'] ?? null) || filled($aboutContent['focus_title'] ?? null) || filled($aboutContent['focus_lead'] ?? null) || filled($aboutContent['focus_items'] ?? []))
        <section class="section section--line">
            <div class="container focus-grid">
                <div>
                    @if (filled($aboutContent['focus_eyebrow'] ?? null))
                        <p class="section-tag" data-reveal="up">{{ $aboutContent['focus_eyebrow'] }}</p>
                    @endif
                    @if (filled($aboutContent['focus_title'] ?? null))
                        <h2 class="journey__title" data-split>{{ $aboutContent['focus_title'] }}</h2>
                    @endif
                    @if (filled($aboutContent['focus_lead'] ?? null))
                        <p class="journey__lead" data-text-reveal>
                            {{ $aboutContent['focus_lead'] }}
                        </p>
                    @endif
                </div>

                @if (filled($aboutContent['focus_items'] ?? []))
                    <ul class="focus-list" data-reveal="right">
                        @foreach ($aboutContent['focus_items'] as $item)
                            <li class="focus-list__item">
                                <x-icon name="check" />
                                <span>{{ $item }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    @endif

    <x-cta
        :title="$aboutContent['cta_title'] ?? ''"
        :lead="$aboutContent['cta_lead'] ?? ''"
    />
@endsection
