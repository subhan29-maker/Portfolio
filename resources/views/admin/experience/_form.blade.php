@php
    /** @var \App\Models\Experience|null $experience */
    $isEdit = isset($experience) && $experience instanceof \App\Models\Experience;
    $action = $isEdit
        ? route('admin.experience.update', $experience)
        : route('admin.experience.store');
    $dateValue = fn ($date) => $date ? $date->format('Y-m-d') : '';
@endphp

<div class="admin-columns">
    <div class="admin-column">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Timeline entry</h2>
                    <p class="admin-card__meta">The label, title and description shown on both timelines.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <x-form.input
                    name="step"
                    label="Step label"
                    :value="$experience->step ?? ''"
                    placeholder="Learning"
                />
                <x-form.input name="title" label="Title" :value="$experience->title ?? ''" />
                <x-form.input name="company" label="Company or context" :value="$experience->company ?? ''" />
                <x-form.textarea
                    name="description"
                    label="Description"
                    :value="$experience->description ?? ''"
                    :rows="7"
                />
            </div>
        </div>
    </div>

    <div class="admin-column admin-column--narrow">
        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Dates and visibility</h2>
            </div>

            <div class="admin-card__body">
                <x-form.input
                    name="start_date"
                    label="Start date"
                    type="date"
                    :value="$dateValue($experience->start_date ?? null)"
                />
                <x-form.input
                    name="end_date"
                    label="End date"
                    type="date"
                    :value="$dateValue($experience->end_date ?? null)"
                    hint="Ignored when the current-position box is ticked."
                />

                <input type="hidden" name="is_current" value="0">
                <x-form.checkbox
                    name="is_current"
                    label="This is a current role"
                    :checked="old('is_current', $experience->is_current ?? false)"
                />

                <x-form.input
                    name="sort_order"
                    label="Position"
                    type="number"
                    :value="$experience->sort_order ?? $nextSortOrder"
                    inputmode="numeric"
                    hint="Lower numbers appear first."
                />

                <input type="hidden" name="is_enabled" value="0">
                <x-form.checkbox
                    name="is_enabled"
                    label="Show this entry on the public site"
                    :checked="old('is_enabled', $experience->is_enabled ?? true)"
                />
            </div>
        </div>
    </div>
</div>

<div class="admin-form-actions">
    <button class="btn btn--primary" type="submit" data-save-button>
        <x-icon name="check" />
        Save Changes
    </button>
    <a class="btn btn--ghost" href="{{ route('admin.experience.index') }}">Cancel</a>
</div>
