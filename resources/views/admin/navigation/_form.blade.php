@php
    /** @var \App\Models\NavigationItem|null $item */
    $isEdit = isset($item) && $item instanceof \App\Models\NavigationItem;
    $action = $isEdit
        ? route('admin.navigation.update', $item)
        : route('admin.navigation.store');
@endphp

<div class="admin-columns">
    <div class="admin-column">
        <div class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Navigation item</h2>
                    <p class="admin-card__meta">Choose a page route, or a section on the home page.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <x-form.input name="label" label="Label" :value="$item->label ?? ''" />

                <x-form.select
                    name="route_name"
                    label="Page route"
                    :options="$routes"
                    :value="$item->route_name ?? 'home'"
                    required
                />

                <x-form.select
                    name="section"
                    label="Home-page section"
                    :options="['' => 'No section — use the page route'] + $sections"
                    :value="$item->section ?? ''"
                    hint="When a section is chosen, the link always points to that section on the home page."
                />

                <x-form.input
                    name="sort_order"
                    label="Position"
                    type="number"
                    :value="$item->sort_order ?? $nextSortOrder"
                    inputmode="numeric"
                    hint="Lower numbers appear first."
                />
            </div>
        </div>
    </div>

    <div class="admin-column admin-column--narrow">
        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Visibility</h2>
            </div>

            <div class="admin-card__body">
                <input type="hidden" name="is_enabled" value="0">
                <x-form.checkbox
                    name="is_enabled"
                    label="Show this item"
                    :checked="old('is_enabled', $item->is_enabled ?? true)"
                />

                <input type="hidden" name="show_desktop" value="0">
                <x-form.checkbox
                    name="show_desktop"
                    label="Show in the desktop header"
                    :checked="old('show_desktop', $item->show_desktop ?? true)"
                />

                <input type="hidden" name="show_mobile" value="0">
                <x-form.checkbox
                    name="show_mobile"
                    label="Show in the mobile menu"
                    :checked="old('show_mobile', $item->show_mobile ?? true)"
                />
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Link check</h2>
            </div>

            <div class="admin-card__body">
                <p class="admin-card__meta">
                    Saved links are resolved through named routes and known section anchors, so they cannot point at a missing page.
                </p>
                @if ($isEdit)
                    <a class="btn btn--ghost btn--sm" href="{{ $item->url() }}" target="_blank" rel="noopener">
                        <x-icon name="external-link" />
                        Test link
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="admin-form-actions">
    <button class="btn btn--primary" type="submit" data-save-button>
        <x-icon name="check" />
        Save Changes
    </button>
    <a class="btn btn--ghost" href="{{ route('admin.navigation.index') }}">Cancel</a>
</div>
