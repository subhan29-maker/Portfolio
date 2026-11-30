@extends('layouts.app')

@section('title', $project->title)
@section('meta_description', \Illuminate\Support\Str::limit($project->summary, 150))

@section('content')
    <article class="project-detail">
        <header class="detail-hero">
            <div class="container">
                <a class="back-link" href="{{ route('projects.index') }}">
                    <x-icon name="arrow-left" class="icon--sm" />
                    All projects
                </a>

                <div class="detail-hero__top">
                    @if (filled($project->role))
                        <p class="section-tag">Project — {{ $project->role }}</p>
                    @endif

                    @if ($project->isDemo)
                        <span class="tag tag--acid">Demo placeholder</span>
                    @else
                        <span class="tag">Case study</span>
                    @endif
                </div>

                @if (filled($project->title))
                    <h1 class="detail-hero__title" data-split>{{ $project->title }}</h1>
                @endif

                @if (filled($project->tagline))
                    <p class="detail-hero__tagline" data-text-reveal data-reveal-delay="120">{{ $project->tagline }}</p>
                @endif

                @if (filled($project->technologies))
                    <ul class="detail-hero__tags" data-reveal="up" data-reveal-delay="180" aria-label="Technologies used">
                        @foreach ($project->technologies as $technology)
                            <li class="tag">{{ $technology }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </header>

        <div class="container">
            <figure class="detail-cover" data-parallax data-reveal="clip">
                <x-image
                    :src="$project->cover"
                    :alt="$project->title.' — main project screenshot'"
                    fallback="images/placeholder.svg"
                    :priority="true"
                />
            </figure>
        </div>

        <div class="container detail-layout">
            <div class="detail-main">
                @if ($project->isDemo)
                    <div class="notice" role="note" data-reveal="up">
                        <x-icon name="info" class="notice__icon" />
                        <div class="notice__body">
                            <h2 class="notice__title" data-split>Demo placeholder</h2>
                            <p class="notice__text" data-text-reveal>
                                This page is example content shipped with the site so the project layout can be seen
                                with realistic information. It does not describe client work.
                            </p>
                        </div>
                    </div>
                @endif

                @if (filled($project->overview))
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>Overview</h2>
                        <div class="prose"><p data-text-reveal>{{ $project->overview }}</p></div>
                    </section>
                @endif

                @if (filled($project->problem) || filled($project->purpose))
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>Purpose and problem</h2>
                        <div class="prose">
                            @if (filled($project->problem))
                                <p data-text-reveal><strong>The problem:</strong> {{ $project->problem }}</p>
                            @endif
                            @if (filled($project->purpose))
                                <p data-text-reveal><strong>The purpose:</strong> {{ $project->purpose }}</p>
                            @endif
                        </div>
                    </section>
                @endif

                @if (filled($project->features))
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>Key features</h2>
                        <ul class="check-list">
                            @foreach ($project->features as $feature)
                                <li class="check-list__item">
                                    <x-icon name="check" />
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (filled($project->highlights))
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>Technical highlights</h2>
                        <ul class="check-list">
                            @foreach ($project->highlights as $highlight)
                                <li class="check-list__item">
                                    <x-icon name="zap" />
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($project->gallery !== [])
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>Screenshots</h2>

                        <div class="gallery-grid">
                            @foreach ($project->gallery as $index => $shot)
                                @php
                                    $shotAlt = $shot['alt'] ?? $project->title.' — screenshot '.($index + 2);
                                @endphp

                                <button
                                    class="gallery-item"
                                    type="button"
                                    data-lightbox
                                    data-src="{{ asset($shot['src']) }}"
                                    data-fallback="{{ asset('images/placeholder.svg') }}"
                                    data-alt="{{ $shotAlt }}"
                                    aria-label="Open screenshot: {{ $shotAlt }}"
                                >
                                    <x-image
                                        :src="$shot['src']"
                                        :alt="$shotAlt"
                                        fallback="images/placeholder.svg"
                                    />
                                    <span class="gallery-item__zoom" aria-hidden="true">
                                        <x-icon name="maximize" class="icon--sm" />
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if (filled($project->contribution))
                    <section class="detail-block" data-reveal="up">
                        <h2 class="detail-block__title" data-split>My contribution</h2>
                        <div class="prose"><p data-text-reveal>{{ $project->contribution }}</p></div>
                    </section>
                @endif
            </div>

            <aside class="detail-aside">
                <div class="detail-card" data-reveal="right">
                    <p class="detail-card__eyebrow">At a glance</p>
                    <h2 class="detail-card__title" data-split>Project details</h2>

                    <dl class="detail-facts">
                        @if (filled($project->role))
                            <div class="detail-facts__row">
                                <dt class="detail-facts__term">Role</dt>
                                <dd class="detail-facts__value">{{ $project->role }}</dd>
                            </div>
                        @endif

                        @if (filled($project->year))
                            <div class="detail-facts__row">
                                <dt class="detail-facts__term">Year</dt>
                                <dd class="detail-facts__value">{{ $project->year }}</dd>
                            </div>
                        @endif

                        @if (filled($project->technologies))
                            <div class="detail-facts__row">
                                <dt class="detail-facts__term">Technologies</dt>
                                <dd class="detail-facts__value">
                                    {{ implode(', ', $project->technologies) }}
                                </dd>
                            </div>
                        @endif

                        <div class="detail-facts__row">
                            <dt class="detail-facts__term">Status</dt>
                            <dd class="detail-facts__value">{{ $project->isDemo ? 'Demo placeholder' : 'Case study' }}</dd>
                        </div>

                        <div class="detail-facts__row">
                            <dt class="detail-facts__term">Live status</dt>
                            <dd class="detail-facts__value">{{ $project->liveStatusLabel() }}</dd>
                        </div>
                    </dl>

                    @if ($project->hasExternalLinks() || $project->isLive())
                        <div class="detail-card__actions">
                            @if ($project->hasLiveLink())
                                <a class="btn btn--accent btn--sm btn--block" href="{{ $project->demoUrl }}" target="_blank" rel="noopener noreferrer">
                                    <span class="btn__label">View Live</span>
                                    <x-icon name="external-link" />
                                </a>
                            @elseif ($project->isLive())
                                <span class="tag tag--acid">Live</span>
                            @endif

                            @if (filled($project->repoUrl))
                                <a class="btn btn--ghost btn--sm btn--block" href="{{ $project->repoUrl }}" target="_blank" rel="noopener noreferrer">
                                    <span class="btn__label">Source code</span>
                                    <x-icon name="github" />
                                </a>
                            @endif
                        </div>
                    @endif

                    <div class="detail-card__actions">
                        <a class="link-arrow" href="{{ route('contact') }}">
                            Discuss a similar project
                            <x-icon name="arrow-up-right" class="icon--sm" />
                        </a>
                    </div>
                </div>
            </aside>
        </div>

        @if ($relatedProjects->isNotEmpty())
            <section class="section section--line">
                <div class="container">
                    <x-section-heading
                        eyebrow="Related"
                        title="Other projects"
                        lead="Projects that share technologies with this one."
                    />

                    <div class="project-grid">
                        @foreach ($relatedProjects as $related)
                            <x-project-card
                                :project="$related"
                                :index="str_pad($loop->index + 1, 2, '0', STR_PAD_LEFT)"
                                :delay="$loop->index * 90"
                            />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif
    </article>

    <div
        class="lightbox"
        data-lightbox-root
        role="dialog"
        aria-modal="true"
        aria-label="Screenshot viewer"
        hidden
    >
        <button class="lightbox__close" type="button" data-lightbox-close aria-label="Close screenshot viewer">
            <x-icon name="close" />
        </button>

        <button class="lightbox__nav lightbox__nav--prev" type="button" data-lightbox-prev aria-label="Previous screenshot">
            <x-icon name="arrow-left" />
        </button>

        <figure class="lightbox__figure">
            <img class="lightbox__image" data-lightbox-image data-fallback="{{ asset('images/placeholder.svg') }}" alt="">
            <figcaption class="lightbox__caption" data-lightbox-caption></figcaption>
        </figure>

        <button class="lightbox__nav lightbox__nav--next" type="button" data-lightbox-next aria-label="Next screenshot">
            <x-icon name="arrow-right" />
        </button>
    </div>

    <x-cta />
@endsection
