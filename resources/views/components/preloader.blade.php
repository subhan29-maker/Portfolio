@php
    $introName = mb_strtoupper((string) ($profile['name'] ?? ''));
    $introLetters = preg_split('//u', $introName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
@endphp

<div class="loader preloader" data-loader aria-hidden="true">
    <div class="loader__inner">
        <p class="preloader__kicker">Portfolio — {{ date('Y') }}</p>

        <div class="loader__brand" aria-hidden="true">
            @foreach ($introLetters as $index => $letter)
                <span class="loader__letter" style="--i: {{ $index }}">{{ $letter === ' ' ? "\u{00A0}" : $letter }}</span>
            @endforeach
        </div>

        <div class="loader__meta">
            <span class="loader__label">Loading the portfolio</span>
            <span class="loader__count"><span data-loader-count>00</span><sup>%</sup></span>
        </div>

        <div class="loader__track">
            <span class="loader__bar" data-loader-bar></span>
        </div>
    </div>
</div>
