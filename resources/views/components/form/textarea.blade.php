@props([
    'name',
    'label',
    'value' => null,
    'hint' => null,
    'required' => false,
    'placeholder' => null,
    'rows' => 6,
    'floating' => false,
])

@php
    $hasError = $errors->has($name);
    $describedBy = collect([
        filled($hint) ? $name.'-hint' : null,
        $hasError ? $name.'-error' : null,
    ])->filter()->implode(' ');

    $controlPlaceholder = $floating
        ? (filled($placeholder) ? $placeholder : ' ')
        : $placeholder;
@endphp

<div class="field {{ $floating ? 'field--float' : '' }} {{ $hasError ? 'field--invalid' : '' }}">
    @if ($floating)
        <div class="field__float">
            <textarea
                class="field__control textarea"
                id="{{ $name }}"
                name="{{ $name }}"
                rows="{{ $rows }}"
                placeholder="{{ $controlPlaceholder }}"
                @if ($required) required @endif
                @if ($hasError) aria-invalid="true" @endif
                @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes }}
            >{{ old($name, $value) }}</textarea>

            <label class="field__label field__label--float" for="{{ $name }}">
                {{ $label }}
                @unless ($required)
                    <span class="field__optional">optional</span>
                @endunless
            </label>
        </div>
    @else
        <label class="field__label" for="{{ $name }}">
            {{ $label }}
            @unless ($required)
                <span class="field__optional">optional</span>
            @endunless
        </label>

        <textarea
            class="field__control textarea"
            id="{{ $name }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @if ($required) required @endif
            @if (filled($placeholder)) placeholder="{{ $placeholder }}" @endif
            @if ($hasError) aria-invalid="true" @endif
            @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes }}
        >{{ old($name, $value) }}</textarea>
    @endif

    @if (filled($hint))
        <p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="field__error" id="{{ $name }}-error">
            <x-icon name="alert" class="icon--sm" />
            {{ $message }}
        </p>
    @enderror
</div>
