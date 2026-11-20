@props(['items' => [], 'direction' => 'left', 'speed' => 58, 'outline' => false])

@php($marqueeItems = array_values(array_filter($items)))
@if (count($marqueeItems))
    <div class="skill-marquee{{ $outline ? ' skill-marquee--outline' : '' }}" data-skill-marquee data-direction="{{ $direction === 'right' ? 'right' : 'left' }}" data-speed="{{ (int) $speed }}" aria-hidden="true">
        <div class="skill-marquee__track" data-marquee-track>
            @for ($copy = 0; $copy < 3; $copy++)
                <div class="skill-marquee__group">
                    @foreach ($marqueeItems as $item)
                        <span class="skill-chip">{{ $item }}</span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>
@endif
