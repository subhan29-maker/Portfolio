@props([
    'title' => 'Have a project in mind?',
    'lead' => 'Tell me what you are building and I will reply honestly about whether I am the right fit.',
    'eyebrow' => 'Start a conversation',
])

<section class="cta-section">
    <div class="container">
        <div class="cta-panel">
            <span class="cta-panel__orbit" aria-hidden="true"></span>

            @if (filled($eyebrow))
                <p class="cta-panel__eyebrow" data-reveal="up">{{ $eyebrow }}</p>
            @endif
            @if (filled($title))
                <h2 class="cta-panel__title" data-split>{{ $title }}</h2>
            @endif
            @if (filled($lead))
                <p class="cta-panel__lead" data-text-reveal>{{ $lead }}</p>
            @endif

            <div class="cta-panel__actions" data-reveal="up" data-reveal-delay="160">
                <a class="btn btn--accent btn--lg" href="{{ route('contact') }}" data-magnetic>
                    <span class="btn__label">Start a project</span>
                    <x-icon name="arrow-right" />
                </a>
                <a class="link-arrow" href="{{ route('projects.index') }}">
                    See the work
                    <x-icon name="arrow-up-right" class="icon--sm" />
                </a>
            </div>

            @if (filled($profile['email'] ?? null))
                <p class="cta-panel__mail" data-reveal="up" data-reveal-delay="220">
                    Or email
                    <a href="mailto:{{ $profile['email'] }}">{{ $profile['email'] }}</a>
                </p>
            @endif
        </div>
    </div>
</section>
