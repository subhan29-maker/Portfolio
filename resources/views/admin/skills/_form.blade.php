@php
    /** @var \App\Models\Skill|null $skill */
    $isEdit = isset($skill) && $skill instanceof \App\Models\Skill;
    $action = $isEdit
        ? route('admin.skills.update', $skill)
        : route('admin.skills.store');
    $categoryOptions = $categories->pluck('name', 'id')->all();
@endphp

<div class="admin-columns">
    <div class="admin-column">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Skill details</h2>
                    <p class="admin-card__meta">A capability inside one category panel.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <x-form.select
                    name="skill_category_id"
                    label="Category"
                    :options="$categoryOptions"
                    :value="$skill->skill_category_id ?? old('skill_category_id')"
                    required
                />
                <x-form.input name="name" label="Name" :value="$skill->name ?? ''" />
                <x-form.textarea
                    name="description"
                    label="Description"
                    :value="$skill->description ?? ''"
                    :rows="3"
                    hint="Optional supporting sentence shown on the Skills page."
                />
                <x-form.input
                    name="icon"
                    label="Icon"
                    :value="$skill->icon ?? ''"
                    hint="Optional. Reserved for future use; category icons are shown today."
                />
                <x-form.input
                    name="sort_order"
                    label="Position"
                    type="number"
                    :value="$skill->sort_order ?? $nextSortOrder"
                    inputmode="numeric"
                    hint="Lower numbers appear first inside the category."
                />

                <input type="hidden" name="is_enabled" value="0">
                <x-form.checkbox
                    name="is_enabled"
                    label="Show this skill on the public site"
                    :checked="old('is_enabled', $skill->is_enabled ?? true)"
                />
            </div>
        </div>
    </div>

    <div class="admin-column admin-column--narrow">
        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Presentation</h2>
            </div>

            <div class="admin-card__body">
                <p class="admin-card__meta">
                    The public skills section deliberately shows no percentages or scores. The name is the pill; the description adds context on the Skills page.
                </p>
                <a class="btn btn--ghost btn--sm" href="{{ route('admin.skills.index') }}">Back to skills</a>
            </div>
        </div>
    </div>
</div>

<div class="admin-form-actions">
    <button class="btn btn--primary" type="submit" data-save-button>
        <x-icon name="check" />
        Save Changes
    </button>
    <a class="btn btn--ghost" href="{{ route('admin.skills.index') }}">Cancel</a>
</div>
