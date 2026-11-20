@extends('layouts.app')

@section('title', 'Skills')
@section('meta_description', 'Skills and tools '.$profile['name'].' works with: HTML, CSS, JavaScript, responsive UI, PHP, Laravel, MySQL, Redis, Git, GitHub, VS Code and AI tools.')

@section('content')
    @php
        $skillWords = collect($skillGroups)
            ->flatMap(fn ($group) => collect($group['items'] ?? [])->pluck('name'))
            ->unique()
            ->values()
            ->all();
    @endphp

    <x-page-hero
        eyebrow="Skills"
        index="03"
        title="What I work with, grouped honestly"
        lead="Grouped by area rather than ranked by score. There are no percentages here — a number out of a hundred would tell you very little about whether I can finish your feature."
        :meta="count($skillWords).' capabilities'"
    />

    @if ($skillGroups !== [])
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div class="section-head__copy">
                        <p class="section-tag" data-reveal="up">The toolkit</p>
                        <h2 class="section-head__title" data-split>Three areas, one working stack.</h2>
                        <p class="section-head__lead" data-text-reveal>
                            These are the tools I actually reach for. The list is short on purpose: depth in a few
                            dependable pieces beats a long list of things I have only opened once.
                        </p>
                        <p class="skill-mosaic__hint" data-text-reveal>Hover a panel for detail, or tap it on a touch screen.</p>
                    </div>
                </div>

                <div class="skill-mosaic">
                    @foreach ($skillGroups as $index => $group)
                        <x-skill-panel
                            :group="$group"
                            :delay="$index * 70"
                            :level="2"
                            :index="str_pad($index + 1, 2, '0', STR_PAD_LEFT)"
                        />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if ($technologies !== [] || $skillWords !== [])
        <section class="skills-band" aria-labelledby="skills-page-band-title">
            <div class="container">
                <div class="skills-band__head">
                    <div>
                        <p class="section-tag" data-reveal="up">In constant use</p>
                        <h2 class="skills-band__title" id="skills-page-band-title" data-split>
                            From the first tag to the <em>last query</em>
                        </h2>
                    </div>

                    <span class="mono muted">{{ count($technologies) }} tools</span>
                </div>
            </div>

            @if ($technologies !== [])
                <x-skill-marquee :items="$technologies" direction="left" :speed="66" />
            @endif
            @if ($skillWords !== [])
                <x-skill-marquee :items="$skillWords" direction="right" :speed="52" :outline="true" />
            @endif
        </section>
    @endif

    <section class="section">
        <div class="container process-grid">
            <div class="process-head">
                <p class="section-tag" data-reveal="up">In practice</p>
                <h2 class="process-head__title" data-split>How these fit together in a project</h2>
                <p class="process-head__lead" data-text-reveal>
                    A typical request in a Laravel application passes through most of this list — not as separate
                    specialities, but as one path from the browser to the database and back.
                </p>

                <a class="link-arrow" href="{{ route('projects.index') }}" data-reveal="up">
                    See it in a project
                    <x-icon name="arrow-up-right" class="icon--sm" />
                </a>
            </div>

            <ol class="steps">
                <li class="step" data-reveal="up">
                    <span class="step__num" aria-hidden="true">01</span>
                    <div>
                        <h3 class="step__title" data-split>Markup and styling</h3>
                        <p class="step__text" data-text-reveal>Blade templates, semantic HTML and CSS built from design tokens, laid out with Grid and Flexbox.</p>
                    </div>
                </li>
                <li class="step" data-reveal="up" data-reveal-delay="90">
                    <span class="step__num" aria-hidden="true">02</span>
                    <div>
                        <h3 class="step__title" data-split>Interaction</h3>
                        <p class="step__text" data-text-reveal>A small amount of vanilla JavaScript where it earns its place: menus, reveals, live validation hints.</p>
                    </div>
                </li>
                <li class="step" data-reveal="up" data-reveal-delay="180">
                    <span class="step__num" aria-hidden="true">03</span>
                    <div>
                        <h3 class="step__title" data-split>Application logic</h3>
                        <p class="step__text" data-text-reveal>Laravel routes and controllers, form requests for validation, and Eloquent models for the domain.</p>
                    </div>
                </li>
                <li class="step" data-reveal="up" data-reveal-delay="270">
                    <span class="step__num" aria-hidden="true">04</span>
                    <div>
                        <h3 class="step__title" data-split>Data</h3>
                        <p class="step__text" data-text-reveal>MySQL tables and relationships, with Redis in front of the expensive reads when it helps.</p>
                    </div>
                </li>
            </ol>
        </div>
    </section>

    <x-cta
        title="Have something that needs building?"
        lead="Tell me what you have in mind and I'll tell you honestly whether it's a good fit."
    />
@endsection
