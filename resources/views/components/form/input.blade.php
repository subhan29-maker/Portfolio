@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'required' => false,
    'autocomplete' => null,
    'placeholder' => null,
    'inputmode' => null,
    'wrapperClass' => '',
    'floating' => false,
    'id' => null,
])

@php
    $id ??= $name;
    $hasError = $errors->has($name);
    $describedBy = collect([
        filled($hint) ? $id.'-hint' : null,
        $hasError ? $id.'-error' : null,
    ])->filter()->implode(' ');

    $controlPlaceholder = $floating
        ? (filled($placeholder) ? $placeholder : ' ')
        : $placeholder;
@endphp

<div class="field {{ $floating ? 'field--float' : '' }} {{ $hasError ? 'field--invalid' : '' }} {{ $wrapperClass }}">
    @if ($floating)
        <div class="field__float">
            <input
                class="field__control input"
                id="{{ $id }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ old($name, $value) }}"
                placeholder="{{ $controlPlaceholder }}"
                @if ($required) required @endif
                @if (filled($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
                @if (filled($inputmode)) inputmode="{{ $inputmode }}" @endif
                @if ($hasError) aria-invalid="true" @endif
                @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes }}
            >

            <label class="field__label field__label--float" for="{{ $id }}">
                {{ $label }}
                @unless ($required)
                    <span class="field__optional">optional</span>
                @endunless
            </label>
        </div>
    @else
        <label class="field__label" for="{{ $id }}">
            {{ $label }}
            @unless ($required)
                <span class="field__optional">optional</span>
            @endunless
        </label>

        <input
            class="field__control input"
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @if (filled($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if ($required) required @endif
            @if (filled($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
            @if (filled($inputmode)) inputmode="{{ $inputmode }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes }}
        >
    @endif

    @if (filled($hint))
        <p class="field__hint" id="{{ $id }}-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="field__error" id="{{ $id }}-error">
            <x-icon name="alert" class="icon--sm" />
            {{ $message }}
        </p>
    @enderror
</div>
