@props([
    'group' => [],
    'delay' => 0,
    'level' => 2,
    'index' => null,
])

@php
    $key = $group['key'] ?? 'default';
    $items = $group['items'] ?? [];
    $panelId = 'skill-panel-'.$key;
    $title = (string) ($group['title'] ?? '');
    $summary = (string) ($group['summary'] ?? '');
@endphp

@if (filled($title) || filled($summary) || $items !== [])
    <article
        class="skill-group skill-group--{{ $key }}"
        data-skill-card
        data-skill-name="{{ $title }}"
        data-reveal="up"
        data-reveal-delay="{{ $delay }}"
    >
        <span class="skill-group__wash" aria-hidden="true"></span>
        <span class="skill-group__rail" aria-hidden="true"><span></span></span>

        @if (filled($title) || $items !== [])
            <header class="skill-group__head">
                <span class="skill-group__icon" aria-hidden="true">
                    <x-icon :name="$group['icon'] ?? 'sparkle'" />
                </span>

                <span class="skill-group__headline">
                    @if (filled($index))
                        <span class="skill-group__index" aria-hidden="true">{{ $index }}</span>
                    @endif

                    @if ($items !== [])
                        <button
                            class="skill-group__toggle"
                            type="button"
                            data-skill-toggle
                            aria-expanded="false"
                            aria-controls="{{ $panelId }}"
                            aria-label="Show {{ $title !== '' ? $title : 'skill' }} details"
                        >
                            <span class="skill-group__toggle-text">Details</span>
                            <span class="skill-group__toggle-icon" aria-hidden="true">
                                <span></span>
                                <span></span>
                            </span>
                        </button>
                    @endif
                </span>
            </header>
        @endif

        @if (filled($title))
            <h{{ $level }} class="skill-group__title" id="skill-title-{{ $key }}" data-split>{{ $title }}</h{{ $level }}>
        @endif
        @if (filled($summary))
            <p class="skill-group__summary" data-text-reveal>{{ $summary }}</p>
        @endif

        @if ($items !== [])
            <ul class="skill-group__preview" aria-hidden="true">
                @foreach ($items as $item)
                    <li class="skill-group__chip">{{ $item['name'] }}</li>
                @endforeach
            </ul>

            <div class="skill-group__body" id="{{ $panelId }}" data-skill-panel>
                <div class="skill-group__body-inner">
                    <ul class="skill-group__items" aria-labelledby="skill-title-{{ $key }}">
                        @foreach ($items as $item)
                            <li class="skill-group__item">
                                <span class="skill-group__name">{{ $item['name'] }}</span>
                                @if (filled($item['description'] ?? null))
                                    <span class="skill-group__desc">{{ $item['description'] }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif
    </article>
@endif
