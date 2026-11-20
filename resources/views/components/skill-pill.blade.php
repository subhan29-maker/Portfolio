@props([
    'name' => '',
    'icon' => null,
])

<span {{ $attributes->merge(['class' => 'skill-pill']) }}>
    @if (filled($icon))
        <x-icon :name="$icon" class="skill-pill__icon" />
    @endif

    {{ $name }}
</span>
