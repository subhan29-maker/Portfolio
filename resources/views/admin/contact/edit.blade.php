@extends('layouts.admin')

@section('title', 'Contact content')

@section('actions')
    <a class="btn btn--ghost btn--sm" href="{{ route('contact') }}" target="_blank" rel="noopener">
        <x-icon name="external-link" />
        View contact page
    </a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.contact.update') }}" data-save-form>
        @csrf
        @method('PUT')

        <section class="admin-section">
            <div class="admin-columns">
                <div class="admin-column">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Contact page hero</h2>
                                <p class="admin-card__meta">The heading at the top of the Contact page.</p>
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
                                hint="The short response-time note beside the page number."
                            />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Direct channels</h2>
                                <p class="admin-card__meta">The panel beside the contact form.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <div class="admin-form-grid">
                                <x-form.input name="channels_eyebrow" label="Eyebrow" :value="$content['channels_eyebrow'] ?? ''" />
                                <x-form.input name="channels_title" label="Title" :value="$content['channels_title'] ?? ''" />
                            </div>

                            <p class="admin-card__meta">
                                Email, WhatsApp and social links come from Profile settings, so they stay consistent across the whole site.
                            </p>

                            <a class="btn btn--ghost btn--sm" href="{{ route('admin.profile.edit') }}">
                                <x-icon name="user" />
                                Edit contact details
                            </a>
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Enquiry form</h2>
                                <p class="admin-card__meta">The form card on the Contact page.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="form_eyebrow" label="Eyebrow" :value="$content['form_eyebrow'] ?? ''" />
                            <x-form.input name="form_title" label="Title" :value="$content['form_title'] ?? ''" />
                            <x-form.textarea name="form_lead" label="Introduction" :value="$content['form_lead'] ?? ''" :rows="3" />
                        </div>
                    </div>
                </div>

                <div class="admin-column admin-column--narrow">
                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Helpful to include</h2>
                                <p class="admin-card__meta">The checklist under the direct channels.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="hints_title" label="Title" :value="$content['hints_title'] ?? ''" />
                            <x-form.textarea
                                name="hints_items"
                                label="Checklist items"
                                :value="\App\Support\ContentLists::linesText($content['hints_items'] ?? [])"
                                :rows="7"
                                hint="One item per line."
                            />
                        </div>
                    </div>

                    <div class="admin-card">
                        <div class="admin-card__head">
                            <div>
                                <h2 class="admin-card__title">Homepage contact section</h2>
                                <p class="admin-card__meta">A shorter version of the same contact content.</p>
                            </div>
                        </div>

                        <div class="admin-card__body">
                            <x-form.input name="home_eyebrow" label="Eyebrow" :value="$content['home_eyebrow'] ?? ''" />
                            <x-form.input name="home_title" label="Title" :value="$content['home_title'] ?? ''" />
                            <x-form.textarea name="home_lead" label="Introduction" :value="$content['home_lead'] ?? ''" :rows="3" />
                            <x-form.input name="home_form_eyebrow" label="Form eyebrow" :value="$content['home_form_eyebrow'] ?? ''" />
                            <x-form.input name="home_form_title" label="Form title" :value="$content['home_form_title'] ?? ''" />
                            <x-form.textarea name="home_form_lead" label="Form introduction" :value="$content['home_form_lead'] ?? ''" :rows="3" />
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
