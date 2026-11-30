@props([
    'project',
    'delay' => 0,
    'index' => null,
    'wide' => false,
])

<div class="pcard-wrap{{ $wide ? ' pcard-wrap--wide' : '' }}" data-reveal="up" data-reveal-delay="{{ $delay }}">
    <article class="pcard{{ $project->hasExternalLinks() || $project->isLive() ? ' pcard--has-actions' : '' }}" data-card-fx>
        <a class="pcard__link" href="{{ route('projects.show', $project->slug) }}" data-cursor="View case" aria-label="View {{ $project->title }} case study">
        <span class="pcard__spot" aria-hidden="true"></span>

        <span class="pcard__media">
            <x-image
                :src="$project->cover"
                :alt="$project->title.' — project screenshot'"
                fallback="images/placeholder.svg"
            />

            @if (filled($index))
                <span class="pcard__index" aria-hidden="true">{{ $index }}</span>
            @endif

            <span class="pcard__open" aria-hidden="true">
                View case
                <x-icon name="arrow-up-right" class="icon--sm" />
            </span>
        </span>

        <div class="pcard__body">
            @if (filled($project->role) || filled($project->year) || $project->isDemo)
                <p class="pcard__eyebrow">
                    @if (filled($project->role))
                        <span>{{ $project->role }}</span>
                    @endif
                    @if (filled($project->year))
                        @if (filled($project->role))
                            <span aria-hidden="true">/</span>
                        @endif
                        <span>{{ $project->year }}</span>
                    @endif
                    @if ($project->isDemo)
                        <span class="tag tag--acid">Demo placeholder</span>
                    @endif
                </p>
            @endif

            @if (filled($project->title))
                <h3 class="pcard__title" data-split>{{ $project->title }}</h3>
            @endif

            @if (filled($project->summary))
                <p class="pcard__summary" data-text-reveal>{{ $project->summary }}</p>
            @endif

            <div class="pcard__footer">
                @if (filled($project->technologies))
                    <ul class="pcard__tags" aria-label="Technologies">
                        @foreach (array_slice($project->technologies, 0, 4) as $technology)
                            <li class="tag">{{ $technology }}</li>
                        @endforeach
                    </ul>
                @endif

                <span class="pcard__arrow" aria-hidden="true">
                    <x-icon name="arrow-up-right" />
                </span>
            </div>
        </div>
        </a>

        @if ($project->hasExternalLinks() || $project->isLive())
            <div class="pcard__actions" aria-label="{{ $project->title }} links">
                @if ($project->hasLiveLink())
                    <a
                        class="pcard__action"
                        href="{{ $project->demoUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Open the live {{ $project->title }} website"
                    >
                        <x-icon name="external-link" class="icon--sm" />
                        <span>Live</span>
                    </a>
                @elseif ($project->isLive())
                    <span class="pcard__action" aria-label="{{ $project->title }} is live">Live</span>
                @endif

                @if (filled($project->repoUrl))
                    <a
                        class="pcard__action"
                        href="{{ $project->repoUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="Open the {{ $project->title }} GitHub repository"
                    >
                        <x-icon name="github" class="icon--sm" />
                        <span>GitHub</span>
                    </a>
                @endif
            </div>
        @endif
    </article>
</div>
