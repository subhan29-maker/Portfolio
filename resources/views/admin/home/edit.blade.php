@extends('layouts.admin')

@section('title', 'Home / Hero')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">
        <x-icon name="external-link" />
        View homepage
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.home.update') }}" data-save-form>
        @csrf
        @method('PUT')

        <section class="admin-section">
            <div class="admin-columns">
                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Identity</h2>
                                <p class="admin-card__meta">The name and role used across the site.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input name="name" label="Name" :value="$values['name'] ?? ''" />
                                <x-form.input name="role" label="Role" :value="$values['role'] ?? ''" />
                            </div>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Hero copy</h2>
                                <p class="admin-card__meta">The first screen visitors see on the homepage.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input
                                name="hero_label"
                                label="Eyebrow label"
                                :value="$values['hero_label'] ?? ''"
                                placeholder="Hello, I'm"
                            />

                            <x-form.input
                                name="hero_headline"
                                label="Headline"
                                :value="$values['hero_headline'] ?? ''"
                                hint="Shown below the name when it differs from the role."
                            />

                            <x-form.textarea
                                name="hero_lead"
                                label="Introduction"
                                :value="$values['hero_lead'] ?? ''"
                                :rows="5"
                                hint="Two or three sentences work best here."
                            />

                            <x-form.input
                                name="availability"
                                label="Availability label"
                                :value="$values['availability'] ?? ''"
                                placeholder="Available for new projects"
                            />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Calls to action</h2>
                                <p class="admin-card__meta">Both destinations point at real pages or home-page sections.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input
                                    name="hero_primary_label"
                                    label="Primary button label"
                                    :value="$values['hero_primary_label'] ?? ''"
                                    placeholder="View projects"
                                />

                                <x-form.select
                                    name="hero_primary_target"
                                    label="Primary destination"
                                    :options="$targets"
                                    :value="$values['hero_primary_target'] ?? 'projects'"
                                    required
                                />

                                <x-form.input
                                    name="hero_secondary_label"
                                    label="Secondary link label"
                                    :value="$values['hero_secondary_label'] ?? ''"
                                    placeholder="Get in touch"
                                />

                                <x-form.select
                                    name="hero_secondary_target"
                                    label="Secondary destination"
                                    :options="$targets"
                                    :value="$values['hero_secondary_target'] ?? 'contact'"
                                    required
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-column admin-column--side">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Profile picture</h2>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-preview-frame">
                                @if ($picture)
                                    <img src="{{ $picture['photo'] }}" alt="{{ $picture['photo_alt'] }}">
                                @else
                                    <img src="{{ asset($defaultPhoto) }}" alt="Default profile picture">
                                @endif
                            </div>

                            <p class="admin-media__caption">
                                The hero uses the same picture as the About page. Upload or replace it from Profile settings.
                                Accepted formats are checked by content, up to {{ $photoMaxLabel }}.
                            </p>

                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.profile.edit') }}">
                                <x-icon name="image" />
                                Change picture
                            </a>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Live preview</h2>
                        </div>

                        <div class="admin-card__body">
                            <p class="admin-card__meta">
                                Save your changes, then open the homepage to check the hero at every screen size.
                            </p>
                            <a class="btn btn--ghost btn--sm" href="{{ route('home') }}" target="_blank" rel="noopener">
                                <x-icon name="external-link" />
                                Open homepage
                            </a>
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
