@php
    /** @var \App\Models\Technology|null $technology */
    $isEdit = isset($technology) && $technology instanceof \App\Models\Technology;

    $value = fn (string $key, mixed $default = null) => old($key, $isEdit ? ($technology->{$key} ?? $default) : $default);

    $currentImage = $isEdit ? $technology->image_path : null;
    $previewUrl = filled(old('library_image'))
        ? \App\Support\MediaUrl::url(old('library_image'), false, 'images/placeholder.svg')
        : ($currentImage ? \App\Support\MediaUrl::url($currentImage, false, 'images/placeholder.svg') : null);

    $libraryOptions = ['' => 'No library image'];
    foreach ($libraryImages as $image) {
        $libraryOptions[$image->path] = $image->name.' — '.$image->path;
    }

    $iconOptions = ['sparkle', 'code', 'layout', 'layers', 'server', 'database', 'terminal', 'zap', 'github', 'image', 'target', 'shield'];
@endphp

<div class="admin-columns">
    <div class="admin-column">
        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Object details</h2>
                    <p class="admin-card__meta">The name, kind and optional link for this skill or technology.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <div class="admin-form-grid">
                    <x-form.input
                        name="name"
                        label="Name"
                        :value="$value('name')"
                        placeholder="Laravel"
                        required
                    />

                    <x-form.input
                        name="slug"
                        label="Key"
                        :value="$value('slug')"
                        hint="Leave blank to generate it from the name."
                    />

                    <x-form.select
                        name="kind"
                        label="Kind"
                        :options="$kinds"
                        :value="$value('kind', 'technology')"
                        required
                    />

                    <x-form.input
                        name="link_url"
                        label="Link"
                        type="url"
                        :value="$value('link_url')"
                        placeholder="https://laravel.com"
                        hint="Optional. Opens in a new tab from the hero."
                    />

                    <div class="field--full">
                        <x-form.textarea
                            name="description"
                            label="Description"
                            :value="$value('description')"
                            :rows="2"
                            hint="Optional supporting line, up to 300 characters."
                        />
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Icon or image</h2>
                    <p class="admin-card__meta">Use a built-in icon, upload a logo, or reuse an image already in the library.</p>
                </div>
            </div>

            <div class="admin-card__body">
                @if ($previewUrl)
                    <div class="admin-media admin-media--current" style="margin-bottom: 1rem;">
                        <img
                            id="technology-image-preview"
                            src="{{ $previewUrl }}"
                            alt=""
                            width="96"
                            height="96"
                            style="object-fit: contain;"
                        >
                    </div>
                @else
                    <div class="admin-media admin-media--current" style="margin-bottom: 1rem;">
                        <img
                            id="technology-image-preview"
                            src="{{ \App\Support\MediaUrl::url('images/placeholder.svg', false) }}"
                            alt=""
                            width="96"
                            height="96"
                            style="object-fit: contain;"
                        >
                    </div>
                @endif

                <x-form.select
                    name="library_image"
                    label="Library image"
                    :options="$libraryOptions"
                    :value="old('library_image', '')"
                    hint="Choose an existing upload. A new upload below takes priority."
                />

                <x-form.file
                    name="image"
                    label="Upload a new logo"
                    accept="image/jpeg,image/png,image/webp"
                    hint="JPG, PNG or WebP. The image wins over the icon."
                    preview="#technology-image-preview"
                />

                @if ($isEdit && $currentImage)
                    <input type="hidden" name="remove_image" value="0">
                    <x-form.checkbox
                        name="remove_image"
                        label="Remove the current image"
                        :checked="old('remove_image', false)"
                        value="1"
                    />
                @endif

                <div class="admin-form-grid" style="margin-top: 1rem;">
                    <x-form.select
                        name="icon"
                        label="Built-in icon"
                        :options="collect($iconOptions)->mapWithKeys(fn ($icon) => [$icon => $icon])->all()"
                        :value="$value('icon', 'sparkle')"
                        hint="Used when there is no uploaded image."
                    />
                </div>
            </div>
        </section>
    </div>

    <div class="admin-column admin-column--narrow">
        <section class="admin-card">
            <div class="admin-card__head">
                <div>
                    <h2 class="admin-card__title">Placement</h2>
                    <p class="admin-card__meta">Where the object appears on the public site.</p>
                </div>
            </div>

            <div class="admin-card__body">
                <input type="hidden" name="is_enabled" value="0">
                <x-form.checkbox
                    name="is_enabled"
                    label="Visible on the public site"
                    :checked="old('is_enabled', $isEdit ? $technology->is_enabled : true)"
                />

                <input type="hidden" name="show_in_marquee" value="0">
                <x-form.checkbox
                    name="show_in_marquee"
                    label="Show in the technology marquees"
                    :checked="old('show_in_marquee', $isEdit ? $technology->show_in_marquee : true)"
                />

                <input type="hidden" name="is_floating" value="0">
                <x-form.checkbox
                    name="is_floating"
                    label="Float around the hero"
                    :checked="old('is_floating', $isEdit ? $technology->is_floating : false)"
                    hint="Floating objects replace the three decorative default chips."
                />

                <x-form.input
                    name="sort_order"
                    label="Position in list"
                    type="number"
                    :value="$value('sort_order', $nextSortOrder)"
                    inputmode="numeric"
                    hint="Lower numbers appear first."
                />

                <x-form.select
                    name="size"
                    label="Floating size"
                    :options="$sizes"
                    :value="$value('size', 'md')"
                />

                <div class="admin-form-grid">
                    <x-form.input
                        name="position_x"
                        label="Horizontal position (%)"
                        type="number"
                        :value="$value('position_x', 50)"
                        inputmode="numeric"
                        min="0"
                        max="100"
                    />

                    <x-form.input
                        name="position_y"
                        label="Vertical position (%)"
                        type="number"
                        :value="$value('position_y', 50)"
                        inputmode="numeric"
                        min="0"
                        max="100"
                    />
                </div>

                <x-form.select
                    name="animation"
                    label="Animation"
                    :options="$animations"
                    :value="$value('animation', 'float')"
                />

                <x-form.input
                    name="animation_delay"
                    label="Animation delay (ms)"
                    type="number"
                    :value="$value('animation_delay', 0)"
                    inputmode="numeric"
                    min="0"
                    max="20000"
                    step="100"
                    hint="Stagger objects so they do not all move together."
                />
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Live preview</h2>
            </div>

            <div class="admin-card__body">
                <div class="technology-preview" aria-hidden="true">
                    <span class="technology-preview__dot"></span>
                    <span class="technology-preview__line"></span>
                    <span class="technology-preview__label">{{ $value('name', 'Technology') }}</span>
                </div>
                <p class="admin-card__meta">
                    The public hero places a floating object at the percentages above. Animation and delay are applied
                    by CSS and are disabled automatically for visitors who prefer reduced motion.
                </p>
            </div>
        </section>
    </div>
</div>

<div class="admin-form-actions">
    <button class="btn btn--primary" type="submit" data-save-button>
        <x-icon name="check" />
        Save Changes
    </button>
    <a class="btn btn--ghost" href="{{ route('admin.technologies.index') }}">Cancel</a>
</div>
