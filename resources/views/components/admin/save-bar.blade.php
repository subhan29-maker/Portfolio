@props([
    'form' => null,
    'label' => 'Save Changes',
    'cancel' => 'Cancel',
    'cancelHref' => null,
])

<div class="admin-save-bar" data-save-bar data-state="clean">
    <div class="admin-save-bar__status" data-save-state>
        <span class="admin-save-bar__dot" aria-hidden="true"></span>
        <span data-save-state-text>All changes saved</span>
    </div>

    <div class="admin-save-bar__actions">
        @if (filled($cancelHref))
            <a class="btn btn--ghost btn--sm" href="{{ $cancelHref }}">{{ $cancel }}</a>
        @endif

        <button
            class="btn btn--primary"
            type="submit"
            @if (filled($form)) form="{{ $form }}" @endif
            data-save-button
            data-label-default="{{ $label }}"
            data-label-saving="Saving..."
            data-label-success="Saved Successfully"
            data-label-error="Save Failed — Try Again"
        >
            <x-icon name="check" />
            <span data-save-button-label>{{ $label }}</span>
        </button>
    </div>
</div>
