@extends('layouts.admin')

@section('title', 'Profile & settings')

@section('content')
    <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" data-save-form>
        @csrf
        @method('PUT')

        <section class="admin-section" aria-label="Profile picture">
            <div class="admin-card">
                <div class="admin-card__head">
                    <h2 class="admin-card__title">Profile picture</h2>
                </div>

                <div class="admin-card__body">
                    <p class="admin-media__caption" style="margin-bottom: 1rem;">
                        Used on the public homepage and About page.
                        @if ($picture)
                            Your uploaded picture is shown instead of the default one.
                        @else
                            The default picture is in use until you upload one.
                        @endif
                    </p>

                    <div class="admin-media admin-media--current">
                        <img
                            class="admin-media__preview admin-media__preview--contain{{ $pictureIsCutout ? ' admin-media__preview--cutout' : '' }}"
                            id="profile-preview"
                            src="{{ $picture['photo'] ?? asset($defaultPhoto) }}"
                            alt="{{ $pictureAlt }}"
                        >

                        <div>
                            @if ($picture)
                                <p class="admin-media__caption">{{ $picturePath }}</p>
                                @if ($pictureIsCutout)
                                    <p class="admin-media__caption">Background removed for natural blending. The original upload is kept as a fallback.</p>
                                @else
                                    <p class="admin-media__caption">Original background kept because a clean cutout was not possible.</p>
                                @endif
                                @if (filled($pictureOriginalPath))
                                    <p class="admin-media__caption">Original: {{ $pictureOriginalPath }}</p>
                                @endif
                            @else
                                <p class="admin-media__caption">{{ $defaultPhoto }}</p>
                                <p class="admin-media__caption">Default picture</p>
                            @endif
                        </div>
                    </div>

                    <div style="margin-top: 1.1rem;">
                        <x-form.file
                            name="photo"
                            label="Upload a new picture"
                            :hint="'JPG, PNG or WebP, up to '.$photoMaxLabel.'. A square or portrait photo works best.'"
                            :max-bytes="$photoMaxBytes"
                            :max-label="$photoMaxLabel"
                            preview="#profile-preview"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        />
                    </div>

                    <div style="margin-top: 1.1rem;">
                        <x-form.input
                            name="photo_alt"
                            label="Picture description"
                            :value="$pictureAlt"
                            hint="Describes the picture for search engines and screen readers."
                        />
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-section" aria-label="Portfolio details">
            <div class="admin-card">
                <div class="admin-card__head">
                    <h2 class="admin-card__title">Portfolio details</h2>
                </div>

                <div class="admin-card__body">
                    <p class="admin-media__caption" style="margin-bottom: 1.1rem;">
                        These values are shown across the public site. Clearing a field and saving hides it.
                    </p>

                    <div class="admin-form-grid admin-form-grid--wide">
                        <x-form.input name="name" label="Name" :value="$values['name']" />

                        <x-form.input name="role" label="Professional title" :value="$values['role']" />

                        <x-form.input
                            name="hero_label"
                            label="Hero label"
                            :value="$values['hero_label']"
                            hint="The small line above your name on the homepage."
                        />

                        <x-form.input
                            name="hero_headline"
                            label="Hero headline"
                            :value="$values['hero_headline']"
                        />

                        <div class="field--full">
                            <x-form.textarea
                                name="hero_lead"
                                label="Introduction"
                                :value="$values['hero_lead']"
                                hint="The short introduction shown under your headline."
                                :rows="3"
                            />
                        </div>

                        <div class="field--full">
                            <x-form.input
                                name="availability"
                                label="Availability line"
                                :value="$values['availability']"
                                hint="For example: Available for new projects."
                            />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="admin-section" aria-label="Contact and social links">
            <div class="admin-card">
                <div class="admin-card__head">
                    <h2 class="admin-card__title">Contact &amp; social links</h2>
                </div>

                <div class="admin-card__body">
                    <p class="admin-media__caption" style="margin-bottom: 1.1rem;">
                        Hidden from the interface while they stay empty.
                    </p>

                    <div class="admin-form-grid">
                        <x-form.input name="email" label="Email address" type="email" :value="$values['email']" />
                        <x-form.input name="phone" label="Phone" :value="$values['phone']" />
                        <x-form.input
                            name="whatsapp"
                            label="WhatsApp number"
                            :value="$values['whatsapp']"
                            hint="Shown in the footer and on the contact page. Include the country code."
                            placeholder="+92 300 0000000"
                        />
                        <x-form.input name="location" label="Location" :value="$values['location']" />

                        <div class="field--full">
                            <x-form.input name="github" label="GitHub URL" type="url" :value="$values['github']" placeholder="https://github.com/you" />
                        </div>

                        <div class="field--full">
                            <x-form.input name="linkedin" label="LinkedIn URL" type="url" :value="$values['linkedin']" placeholder="https://www.linkedin.com/in/you" />
                        </div>

                        <div class="field--full">
                            <x-form.input name="x" label="X URL" type="url" :value="$values['x']" placeholder="https://x.com/you" />
                        </div>
                    </div>
                </div>

                <div class="admin-card__foot">
                    <button class="btn btn--primary" type="submit" data-save-button>
                        <x-icon name="check" />
                        Save Changes
                    </button>
                </div>
            </div>
        </section>
    </form>

    <section class="admin-section" aria-label="Default picture">
        <div class="admin-card">
            <div class="admin-card__head">
                <h2 class="admin-card__title">Reset picture</h2>
            </div>

            <div class="admin-card__body">
                <p class="admin-media__caption" style="margin-bottom: 1rem;">
                    Revert to the default picture shipped with the portfolio. Your uploaded picture and the retained original are deleted
                    and cannot be recovered, so download them first if you want to keep them. The shipped placeholder is never deleted.
                </p>

                @unless ($picture)
                    <p class="admin-media__caption" role="status">The default profile placeholder is already active. No uploaded picture needs to be reset.</p>
                @endunless

                <form
                    method="POST"
                    action="{{ route('admin.profile.picture.destroy') }}"
                    data-confirm="{{ filled($picturePath) ? 'Reset your profile picture to the default placeholder? A custom uploaded picture will be permanently deleted if one is stored.' : 'The default profile placeholder is already active. No uploaded picture will be removed.' }}"
                >
                    @csrf
                    @method('DELETE')

                    <button class="btn btn--danger btn--sm profile-picture-reset__button" type="submit">
                        <x-icon name="trash" />
                        {{ $picture ? 'Restore default picture' : 'Reset picture' }}
                    </button>
                </form>
            </div>
        </div>
    </section>
@endsection
