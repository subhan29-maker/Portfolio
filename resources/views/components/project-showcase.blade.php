@props(['projects'])

@php
    $items = $projects instanceof \Illuminate\Support\Collection
        ? $projects->values()
        : collect($projects)->values();
@endphp

<div class="worklist" data-project-showcase>
    {{-- A single decorative preview layer keeps the list itself typographic. --}}
    <div class="worklist__preview" data-project-preview aria-hidden="true">
        @foreach ($items as $project)
            <figure class="worklist__preview-frame{{ $loop->first ? ' is-active' : '' }}" data-project-preview-image="{{ $project->slug }}">
                <x-image
                    :src="$project->cover"
                    alt=""
                    fallback="images/placeholder.svg"
                    loading="eager"
                />
            </figure>
        @endforeach
    </div>

    <ol class="worklist__list">
        @foreach ($items as $project)
            <li
                class="worklist__row"
                data-project-row
                data-project-slug="{{ $project->slug }}"
                data-reveal="up"
                data-reveal-delay="{{ $loop->index * 70 }}"
            >
                <div class="worklist__grid">
                    <span class="worklist__index" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>

                    <div class="worklist__main">
                        <h3 class="worklist__title" data-split>
                            <a
                                class="worklist__link"
                                href="{{ route('projects.show', $project->slug) }}"
                                data-project-link
                                data-cursor="View case"
                            >
                                {{ $project->title }}
                            </a>
                        </h3>

                        @if (filled($project->summary))
                            <p class="worklist__summary" data-text-reveal>{{ \Illuminate\Support\Str::limit($project->summary, 190) }}</p>
                        @endif

                        <span class="worklist__hint" aria-hidden="true">
                            Tap to preview
                            <x-icon name="chevron-right" class="icon--sm" />
                        </span>
                    </div>

                    <div class="worklist__meta">
                        @if (filled($project->role))
                            <span>{{ $project->role }}</span>
                        @endif
                        @if (filled($project->year))
                            <span>{{ $project->year }}</span>
                        @endif
                        @if ($project->isDemo)
                            <span class="worklist__tag">Demo placeholder</span>
                        @endif
                    </div>

                    <div class="worklist__actions">
                        @if ($project->hasLiveLink())
                            <a class="worklist__ext" href="{{ $project->demoUrl }}" target="_blank" rel="noopener noreferrer">
                                Live
                                <x-icon name="external-link" class="icon--sm" />
                            </a>
                        @elseif ($project->isLive())
                            <span class="worklist__ext" aria-label="{{ $project->title }} is live">Live</span>
                        @endif

                        @if (filled($project->repoUrl))
                            <a class="worklist__ext" href="{{ $project->repoUrl }}" target="_blank" rel="noopener noreferrer">
                                GitHub
                                <x-icon name="external-link" class="icon--sm" />
                            </a>
                        @endif

                        <span class="worklist__arrow" aria-hidden="true">
                            <x-icon name="arrow-up-right" />
                        </span>
                    </div>
                </div>

                <div
                    class="worklist__inline"
                    id="project-inline-{{ $project->slug }}"
                    data-project-inline
                    aria-hidden="true"
                    inert
                >
                    <div class="worklist__inline-inner">
                        <figure class="worklist__inline-media">
                            <x-image
                                :src="$project->cover"
                                :alt="$project->title.' — project screenshot'"
                                fallback="images/placeholder.svg"
                                loading="lazy"
                            />
                        </figure>

                        <div class="worklist__inline-copy">
                            @if (filled($project->summary))
                                <p>{{ $project->summary }}</p>
                            @endif

                            @if (filled($project->technologies))
                                <ul class="worklist__tags" aria-label="Technologies used">
                                    @foreach (array_slice($project->technologies, 0, 6) as $technology)
                                        <li>{{ $technology }}</li>
                                    @endforeach
                                </ul>
                            @endif

                            <div class="worklist__inline-actions">
                                <a class="btn btn--accent btn--sm" href="{{ route('projects.show', $project->slug) }}">
                                    <span class="btn__label">Open case study</span>
                                    <x-icon name="arrow-right" />
                                </a>

                                @if ($project->hasLiveLink())
                                    <a class="link-arrow" href="{{ $project->demoUrl }}" target="_blank" rel="noopener noreferrer">
                                        View Live
                                        <x-icon name="external-link" class="icon--sm" />
                                    </a>
                                @elseif ($project->isLive())
                                    <span class="tag tag--acid">Live</span>
                                @endif

                                @if (filled($project->repoUrl))
                                    <a class="link-arrow" href="{{ $project->repoUrl }}" target="_blank" rel="noopener noreferrer">
                                        GitHub
                                        <x-icon name="external-link" class="icon--sm" />
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </li>
        @endforeach
    </ol>
</div>
