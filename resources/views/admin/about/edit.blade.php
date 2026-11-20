@extends('layouts.admin')

@section('title', 'About')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('about') }}" target="_blank" rel="noopener">
        <x-icon name="external-link" />
        View About page
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.about.update') }}" data-save-form>
        @csrf
        @method('PUT')

        <section class="admin-section">
            <div class="admin-columns">
                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Page hero</h2>
                                <p class="admin-card__meta">The heading at the top of the About page.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input name="eyebrow" label="Eyebrow" :value="$content['eyebrow'] ?? ''" />
                                <x-form.input name="index" label="Page number" :value="$content['index'] ?? ''" inputmode="numeric" />
                            </div>

                            <x-form.input name="title" label="Title" :value="$content['title'] ?? ''" />
                            <x-form.textarea name="lead" label="Introduction" :value="$content['lead'] ?? ''" :rows="4" />
                            <x-form.input
                                name="meta"
                                label="Meta label"
                                :value="$content['meta'] ?? ''"
                                hint="Leave blank to hide this label."
                            />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Story</h2>
                                <p class="admin-card__meta">The main introduction beside your portrait.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="story_eyebrow" label="Eyebrow" :value="$content['story_eyebrow'] ?? ''" />
                            <x-form.input name="story_title" label="Title" :value="$content['story_title'] ?? ''" />
                            <x-form.textarea
                                name="story_paragraphs"
                                label="Paragraphs"
                                :value="\App\Support\ContentLists::linesText($content['story_paragraphs'] ?? [])"
                                :rows="8"
                                hint="One paragraph per line."
                            />

                            <x-form.textarea
                                name="facts"
                                label="Fact grid"
                                :value="\App\Support\ContentLists::pairsText($content['facts'] ?? [])"
                                :rows="6"
                                hint="One per line, formatted as Label | Value."
                            />

                            <x-form.input
                                name="education"
                                label="Education"
                                :value="$content['education'] ?? ''"
                                hint="Optional. Shown as a fact-grid row when filled."
                            />

                            <x-form.textarea
                                name="courses"
                                label="Courses"
                                :value="\App\Support\ContentLists::linesText($content['courses'] ?? [])"
                                :rows="4"
                                hint="One course per line."
                            />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Journey copy</h2>
                                <p class="admin-card__meta">The introduction beside the shared experience timeline.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="journey_eyebrow" label="Eyebrow" :value="$content['journey_eyebrow'] ?? ''" />
                            <x-form.input name="journey_title" label="Title" :value="$content['journey_title'] ?? ''" />
                            <x-form.textarea name="journey_lead" label="Introduction" :value="$content['journey_lead'] ?? ''" :rows="3" />
                            <x-form.input name="journey_link_label" label="Link label" :value="$content['journey_link_label'] ?? ''" />
                        </div>
                    </div>
                </div>

                <div class="admin-column admin-column--narrow">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Portrait</h2>
                        </div>

                        <div class="admin-card__body">
                            <p class="admin-card__meta">
                                The About page uses the same portrait as the homepage. Change it from Profile settings.
                            </p>
                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.profile.edit') }}">
                                <x-icon name="image" />
                                Profile picture
                            </a>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Homepage preview</h2>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="preview_eyebrow" label="Eyebrow" :value="$content['preview_eyebrow'] ?? ''" />
                            <x-form.input
                                name="preview_title"
                                label="Title"
                                :value="$content['preview_title'] ?? ''"
                                hint="You can wrap one phrase in <em>...</em> for the accent style."
                            />
                            <x-form.textarea
                                name="preview_paragraphs"
                                label="Paragraphs"
                                :value="\App\Support\ContentLists::linesText($content['preview_paragraphs'] ?? [])"
                                :rows="5"
                                hint="One paragraph per line."
                            />
                            <x-form.textarea
                                name="preview_stats"
                                label="Stats"
                                :value="\App\Support\ContentLists::statsText($content['preview_stats'] ?? [])"
                                :rows="4"
                                hint="One per line, formatted as Value | Label | Suffix."
                            />
                            <x-form.input name="preview_journey_label" label="Journey link label" :value="$content['preview_journey_label'] ?? ''" />
                            <x-form.input name="preview_contact_label" label="Contact link label" :value="$content['preview_contact_label'] ?? ''" />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Call to action</h2>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="cta_title" label="Title" :value="$content['cta_title'] ?? ''" />
                            <x-form.textarea name="cta_lead" label="Supporting text" :value="$content['cta_lead'] ?? ''" :rows="3" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-section">
            <div class="admin-columns">
                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Principles</h2>
                                <p class="admin-card__meta">The six habits section. Icons are assigned in order.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input name="principles_eyebrow" label="Eyebrow" :value="$content['principles_eyebrow'] ?? ''" />
                                <x-form.input name="principles_title" label="Title" :value="$content['principles_title'] ?? ''" />
                            </div>
                            <x-form.textarea name="principles_lead" label="Introduction" :value="$content['principles_lead'] ?? ''" :rows="3" />
                            <x-form.textarea
                                name="principles"
                                label="Principle rows"
                                :value="\App\Support\ContentLists::principlesText($content['principles'] ?? [])"
                                :rows="10"
                                hint="One per line, formatted as Title | Description."
                            />
                        </div>
                    </div>
                </div>

                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Currently</h2>
                                <p class="admin-card__meta">The focus list at the bottom of the page.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input name="focus_eyebrow" label="Eyebrow" :value="$content['focus_eyebrow'] ?? ''" />
                                <x-form.input name="focus_title" label="Title" :value="$content['focus_title'] ?? ''" />
                            </div>
                            <x-form.textarea name="focus_lead" label="Introduction" :value="$content['focus_lead'] ?? ''" :rows="3" />
                            <x-form.textarea
                                name="focus_items"
                                label="Focus items"
                                :value="\App\Support\ContentLists::linesText($content['focus_items'] ?? [])"
                                :rows="6"
                                hint="One item per line."
                            />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="admin-form-actions">
            <button class="btn btn--primary" type="submit" data-save-button>
                <x-icon name="check" />
                Save Changes
            </button>
            <a class="btn btn--ghost" href="{{ route('admin.dashboard') }}">Cancel</a>
        </div>
    </form>
@endsection
