@props([
    'name',
    'label',
    'hint' => null,
    'checked' => false,
    'value' => '1',
    'id' => null,
])

@php
    $id ??= $name;
@endphp

<div class="admin-checkbox">
    <input
        type="checkbox"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $value }}"
        @if ($checked) checked @endif
        {{ $attributes }}
    >

    <label class="admin-checkbox__label" for="{{ $id }}">
        {{ $label }}
        @if (filled($hint))
            <span class="admin-checkbox__hint">{{ $hint }}</span>
        @endif
    </label>
</div>
