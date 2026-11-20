@extends('layouts.admin')

@section('title', 'Footer')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('home') }}#contact" target="_blank" rel="noopener">
        <x-icon name="external-link" />
        View footer
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.footer.update') }}" data-save-form>
        @csrf
        @method('PUT')

        <section class="admin-section">
            <div class="admin-columns">
                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Footer identity</h2>
                                <p class="admin-card__meta">
                                    The footer reuses your profile name and contact details so there is only one copy to keep current.
                                </p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="name" label="Name" :value="$values['name'] ?? ''" />
                            <x-form.input
                                name="email"
                                label="Email address"
                                type="email"
                                :value="$values['email'] ?? ''"
                                hint="Used everywhere on the site. Leave blank to hide the email link."
                            />
                            <x-form.input
                                name="whatsapp"
                                label="WhatsApp number"
                                :value="$values['whatsapp'] ?? ''"
                                hint="Used by the public footer. Leave blank to hide the WhatsApp link."
                            />
                        </div>
                    </div>
                </div>

                <div class="admin-column admin-column--narrow">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <h2 class="admin-card__title">Other contact details</h2>
                        </div>

                        <div class="admin-card__body">
                            <p class="admin-card__meta">
                                Social links, the phone number and the profile picture are managed on the Profile settings screen.
                            </p>
                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.profile.edit') }}">
                                <x-icon name="user" />
                                Profile settings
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
