@if (filled($objectImage ?? null))
    <img
        class="hero__float-image"
        src="{{ $objectImage }}"
        alt=""
        width="22"
        height="22"
        loading="lazy"
        decoding="async"
    >
@elseif (filled($object['has_icon'] ?? false))
    <x-icon :name="$object['icon'] ?? 'sparkle'" class="hero__float-icon" />
@else
    <span class="hero__chip-dot" aria-hidden="true"></span>
@endif

<span class="hero__float-label">{{ $object['name'] ?? '' }}</span>
