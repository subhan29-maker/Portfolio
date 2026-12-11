@extends('layouts.app')

@section('meta_description', $profile['name'].' is a full-stack developer building responsive, database-driven web applications with HTML, CSS, JavaScript, PHP and Laravel.')

@section('content')
    @php
        $skillWords = collect($skillGroups)
            ->flatMap(fn ($group) => collect($group['items'] ?? [])->pluck('name'))
            ->unique()
            ->values()
            ->all();
        $photoIsCutout = (bool) ($profile['photo_is_cutout'] ?? false);
        $previewTitle = (string) ($aboutContent['preview_title'] ?? '');
        $previewTitleHtml = str_replace(['&lt;em&gt;', '&lt;/em&gt;'], ['<em>', '</em>'], e($previewTitle));
        $homeContactTitle = (string) ($contactContent['home_title'] ?? '');
        $homeContactTitleHtml = str_replace(['&lt;em&gt;', '&lt;/em&gt;'], ['<em>', '</em>'], e($homeContactTitle));
    @endphp

    <x-hero-orbit :featured-count="$projects->count()" />

    <section class="section about-preview" id="about" aria-labelledby="about-title">
        <div class="container about-preview__grid">
            <div class="about-preview__visual" data-reveal="left">
                <figure class="about-preview__frame{{ $photoIsCutout ? ' about-preview__frame--cutout' : '' }}" data-tilt="2">
                    <x-image
                        :src="$profile['photo']"
                        :alt="$profile['photo_alt']"
                        fallback="images/profile/profile-placeholder.svg"
                        :cutout="$photoIsCutout"
                    />
                    @if (filled($profile['name']) || filled($profile['role']) || filled($profile['availability'] ?? null))
                        <figcaption class="about-preview__note">
                            @if (filled($profile['name']) || filled($profile['role']))
                                <span>
                                    {{ $profile['name'] }}
                                    @if (filled($profile['name']) && filled($profile['role'])) — @endif
                                    {{ $profile['role'] }}
                                </span>
                            @endif
                            @if (filled($profile['availability'] ?? null))
                                <b>{{ $profile['availability'] }}</b>
                            @endif
                        </figcaption>
                    @endif
                </figure>
            </div>

            <div class="about-preview__copy">
                @if (filled($aboutContent['preview_eyebrow'] ?? null))
                    <p class="section-tag" data-reveal="up">{{ $aboutContent['preview_eyebrow'] }}</p>
                @endif

                @if (filled($previewTitle))
                    <h2 class="about-preview__statement" id="about-title" data-split>
                        {!! $previewTitleHtml !!}
                    </h2>
                @endif

                @if (filled($aboutContent['preview_paragraphs'] ?? []))
                    <div class="about-preview__body">
                        @foreach ($aboutContent['preview_paragraphs'] as $paragraph)
                            <p data-text-reveal @if ($loop->index > 0) data-reveal-delay="{{ $loop->index * 90 }}" @endif>
                                {{ $paragraph }}
                            </p>
                        @endforeach
                    </div>
                @endif

                @if (filled($aboutContent['preview_stats'] ?? []))
                    <dl class="about-stats" data-reveal="up" data-reveal-delay="140">
                        @foreach ($aboutContent['preview_stats'] as $stat)
                            <div class="about-stat">
                                <dt class="about-stat__label">{{ $stat['label'] ?? '' }}</dt>
                                <dd class="about-stat__value">
                                    {{ $stat['value'] ?? '' }}
                                    @if (filled($stat['suffix'] ?? null))
                                        <span>{{ $stat['suffix'] }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if (filled($aboutContent['preview_journey_label'] ?? null) || filled($aboutContent['preview_contact_label'] ?? null))
                    <div class="about-preview__actions" data-reveal="up" data-reveal-delay="180">
                        @if (filled($aboutContent['preview_journey_label'] ?? null))
                            <a class="btn btn--ghost" href="#experience">
                                <span class="btn__label">{{ $aboutContent['preview_journey_label'] }}</span>
                                <x-icon name="arrow-down" />
                            </a>
                        @endif
                        @if (filled($aboutContent['preview_contact_label'] ?? null))
                            <a class="link-arrow" href="#contact">
                                {{ $aboutContent['preview_contact_label'] }}
                                <x-icon name="arrow-up-right" class="icon--sm" />
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($skillGroups !== [] || $technologies !== [])
        <section class="skills-band" id="skills" aria-labelledby="skills-title">
            <div class="container">
                <div class="skills-band__head">
                    <div>
                        <p class="section-tag" data-reveal="up">The toolkit</p>
                        <x-reveal-text as="h2" id="skills-title" class="skills-band__title">
                            Tools I reach for, <em>every day</em>
                        </x-reveal-text>
                    </div>

                    <a class="link-arrow" href="{{ route('skills') }}">
                        All skills
                        <x-icon name="arrow-up-right" class="icon--sm" />
                    </a>
                </div>
            </div>

            @if ($technologies !== [])
                <x-skill-marquee :items="$technologies" direction="left" :speed="66" />
            @endif
            @if ($skillWords !== [])
                <x-skill-marquee :items="$skillWords" direction="right" :speed="52" :outline="true" />
            @endif

            @if ($technologies !== [] || $skillWords !== [])
                <p class="sr-only">
                    @if ($technologies !== [])
                        Technologies I work with: {{ implode(', ', $technologies) }}.
                    @endif
                    @if ($skillWords !== [])
                        Capabilities: {{ implode(', ', $skillWords) }}.
                    @endif
                </p>
            @endif

            @if ($skillGroups !== [])
                <div class="container">
                    <ul class="capability-list">
                        @foreach ($skillGroups as $index => $group)
                        <li class="capability" data-reveal="up" data-reveal-delay="{{ $index * 80 }}">
                            <span class="capability__index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>

                            <div class="capability__body">
                                @if (filled($group['title'] ?? null))
                                    <div class="capability__head">
                                        <span class="capability__icon" aria-hidden="true">
                                            <x-icon :name="$group['icon'] ?? 'sparkle'" />
                                        </span>
                                        <h3 class="capability__title" data-split>{{ $group['title'] }}</h3>
                                    </div>
                                @endif

                                @if (filled($group['summary'] ?? null))
                                    <p class="capability__summary" data-text-reveal>{{ $group['summary'] }}</p>
                                @endif

                                @if (filled($group['items'] ?? []))
                                    <ul class="capability__items" aria-label="{{ $group['title'] ?? 'Skills' }}">
                                        @foreach ($group['items'] as $item)
                                            <li>
                                                <x-skill-pill :name="$item['name']" />
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </li>
                        @endforeach
                    </ul>

                    <div class="skills-band__foot">
                        <p data-text-reveal>
                            Grouped by area, not ranked by percentage. The skills page explains how the pieces fit together
                            in a real Laravel project.
                        </p>
                        <span class="mono muted">{{ str_pad((string) count($skillWords), 2, '0', STR_PAD_LEFT) }} capabilities</span>
                    </div>
                </div>
            @endif
        </section>
    @endif

    <section class="section experience" id="experience" aria-labelledby="experience-title">
        <div class="container experience__grid">
            @if (filled($aboutContent['journey_eyebrow'] ?? null) || filled($aboutContent['journey_title'] ?? null) || filled($aboutContent['journey_lead'] ?? null) || filled($aboutContent['journey_link_label'] ?? null))
                <div class="experience__intro">
                    @if (filled($aboutContent['journey_eyebrow'] ?? null))
                        <p class="section-tag" data-reveal="up">{{ $aboutContent['journey_eyebrow'] }}</p>
                    @endif
                    @if (filled($aboutContent['journey_title'] ?? null))
                        <h2 class="experience__title" id="experience-title" data-split>
                            {{ $aboutContent['journey_title'] }}
                        </h2>
                    @endif
                    @if (filled($aboutContent['journey_lead'] ?? null))
                        <p class="experience__lead" data-text-reveal>
                            {{ $aboutContent['journey_lead'] }}
                        </p>
                    @endif
                    @if (filled($aboutContent['journey_link_label'] ?? null))
                        <a class="link-arrow" href="#projects" data-reveal="up">
                            {{ $aboutContent['journey_link_label'] }}
                            <x-icon name="arrow-up-right" class="icon--sm" />
                        </a>
                    @endif
                </div>
            @endif

            @if ($experiences !== [])
                <ol class="experience-list">
                    @foreach ($experiences as $index => $experience)
                        <li class="experience-item" data-reveal="up" @if ($index > 0) data-reveal-delay="{{ min($index * 120, 360) }}" @endif>
                            <span class="experience-item__index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="experience-item__body">
                                @if (filled($experience['step']) || filled($experience['company']) || filled($experience['period']))
                                    <p class="experience-item__step">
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
                                    <h3 class="experience-item__title" data-split>{{ $experience['title'] }}</h3>
                                @endif
                                @if (filled($experience['description']))
                                    <p class="experience-item__text" data-text-reveal>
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

    @if ($projects->isNotEmpty())
        <section
            class="section work-showcase"
            id="projects"
            @if (filled($workContent['title'] ?? null))
                aria-labelledby="projects-title"
            @else
                aria-label="Selected work"
            @endif
        >
            <div class="container">
                <div class="section-head">
                    <div class="section-head__copy">
                        <p class="section-tag" data-reveal="up">Selected work</p>
                        @if (filled($workContent['title'] ?? null))
                            <x-reveal-text
                                as="h2"
                                id="projects-title"
                                class="section-head__title"
                                :text="$workContent['title']"
                            />
                        @endif
                        <p class="section-head__lead" data-text-reveal>
                            A closer look at what I have been building — the problem, the decisions and the technologies
                            behind each one.
                        </p>
                    </div>
                    <div class="section-head__side work-showcase__side">
                        <span class="mono muted">{{ str_pad((string) $projects->count(), 2, '0', STR_PAD_LEFT) }} projects</span>
                        <a class="link-arrow" href="{{ route('projects.index') }}">
                            All projects
                            <x-icon name="arrow-up-right" class="icon--sm" />
                        </a>
                    </div>
                </div>

                <x-project-showcase :projects="$projects" />
            </div>
        </section>
    @endif

    <section class="section home-contact" id="contact" aria-labelledby="contact-title">
        <div class="container home-contact__grid">
            <div class="home-contact__intro" data-reveal="left">
                @if (filled($contactContent['home_eyebrow'] ?? null))
                    <p class="section-tag">{{ $contactContent['home_eyebrow'] }}</p>
                @endif
                @if (filled($homeContactTitle))
                    <h2 class="home-contact__title" id="contact-title" data-split>
                        {!! $homeContactTitleHtml !!}
                    </h2>
                @endif
                @if (filled($contactContent['home_lead'] ?? null))
                    <p class="home-contact__lead" data-text-reveal>
                        {{ $contactContent['home_lead'] }}
                    </p>
                @endif

                @include('partials.contact-channels')

                @if (filled($profile['socials'] ?? []))
                    <div class="home-contact__socials">
                        @foreach ($profile['socials'] as $social)
                            <a class="tag" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                                <x-icon :name="$social['icon']" class="icon--sm" />
                                {{ $social['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="home-contact__form" data-reveal="right">
                @if (filled($contactContent['home_form_eyebrow'] ?? null) || filled($contactContent['home_form_title'] ?? null) || filled($contactContent['home_form_lead'] ?? null))
                    <header class="home-contact__form-head">
                        @if (filled($contactContent['home_form_eyebrow'] ?? null))
                            <p class="section-tag">{{ $contactContent['home_form_eyebrow'] }}</p>
                        @endif
                        @if (filled($contactContent['home_form_title'] ?? null))
                            <h3 data-split>{{ $contactContent['home_form_title'] }}</h3>
                        @endif
                        @if (filled($contactContent['home_form_lead'] ?? null))
                            <p data-text-reveal>
                                {{ $contactContent['home_form_lead'] }}
                            </p>
                        @endif
                    </header>
                @endif

                @include('partials.contact-form')
            </div>
        </div>
    </section>
@endsection
