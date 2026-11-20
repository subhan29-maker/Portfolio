@php
    /** @var \App\Models\SkillCategory|null $category */
    $isEdit = isset($category) && $category instanceof \App\Models\SkillCategory;
    $action = $isEdit
        ? route('admin.skill-categories.update', $category)
        : route('admin.skill-categories.store');
@endphp

<div class="admin-columns">
    <div class="admin-column">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Category details</h2>
                    <p class="admin-card__meta">The title, icon and summary of one skills panel.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <x-form.input name="name" label="Name" :value="$category->name ?? ''" />
                <x-form.input
                    name="slug"
                    label="Key"
                    :value="$category->slug ?? ''"
                    hint="Used in the CSS class for the panel. Leave blank to generate it from the name."
                />
                <x-form.input
                    name="icon"
                    label="Icon"
                    :value="$category->icon ?? ''"
                    hint="One of: sparkle, code, layout, layers, server, database, terminal, zap."
                />
                <x-form.textarea
                    name="summary"
                    label="Summary"
                    :value="$category->summary ?? ''"
                    :rows="3"
                    hint="A short sentence shown under the category title."
                />
                <x-form.input
                    name="sort_order"
                    label="Position"
                    type="number"
                    :value="$category->sort_order ?? $nextSortOrder"
                    inputmode="numeric"
                    hint="Lower numbers appear first. The arrow buttons on the skills screen can reorder categories too."
                />

                <input type="hidden" name="is_enabled" value="0">
                <x-form.checkbox
                    name="is_enabled"
                    label="Show this category on the public site"
                    :checked="old('is_enabled', $category->is_enabled ?? true)"
                />
            </div>
        </div>
    </div>

    <div class="admin-column admin-column--narrow">
        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">How it appears</h2>
            </div>

            <div class="admin-card__body">
                <p class="admin-card__meta">
                    Categories appear in order on the homepage capabilities list and the Skills page. Each skill inside a category is shown as a pill.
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
