@if (session('contact_status'))
    <div class="alert alert--success" role="status">
        <x-icon name="check" class="alert__icon" />
        <p>{{ session('contact_status') }}</p>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert--error" role="alert">
        <x-icon name="alert" class="alert__icon" />
        <div>
            <p class="alert__title">Your message wasn't sent yet</p>
            <p class="alert__text">
                {{ $errors->count() === 1
                    ? 'One field needs attention — it is highlighted below.'
                    : $errors->count().' fields need attention — they are highlighted below.' }}
            </p>
        </div>
    </div>
@endif

<form class="contact-form form-grid form-grid--two" method="POST" action="{{ route('contact.store') }}" data-contact-form>
    @csrf

    <x-form.input
        name="name"
        label="Your name"
        autocomplete="name"
        placeholder="Jane Doe"
        :required="true"
        :maxlength="80"
        :floating="true"
    />

    <x-form.input
        name="email"
        label="Email address"
        type="email"
        autocomplete="email"
        placeholder="you@example.com"
        :required="true"
        :maxlength="120"
        :floating="true"
    />

    <x-form.input
        name="phone"
        label="Phone"
        type="tel"
        inputmode="tel"
        autocomplete="tel"
        placeholder="+1 555 000 0000"
        hint="Only if you'd prefer a call."
        :maxlength="30"
        :floating="true"
    />

    <x-form.input
        name="subject"
        label="Subject"
        placeholder="New Laravel application"
        :required="true"
        :maxlength="140"
        :floating="true"
    />

    <x-form.input
        name="budget"
        label="Your Budget Range"
        placeholder="e.g. PKR 20,000 - 40,000"
        hint="Optional — any currency or format is welcome."
        autocomplete="off"
        wrapperClass="field--full"
        :maxlength="40"
        :floating="true"
    />

    <x-form.textarea
        name="message"
        label="Message"
        placeholder="What are you building, and what would you like help with?"
        hint="A few sentences is plenty. Minimum 20 characters."
        :required="true"
        :maxlength="2000"
        :rows="7"
        wrapperClass="field--full"
        :floating="true"
    />

    {{-- Honeypot: hidden from people, filled by bots. --}}
    <div class="honeypot" aria-hidden="true">
        <label for="website">Website</label>
        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
    </div>

    <div class="contact-form__actions field--full">
        <button class="btn btn--accent btn--lg" type="submit" data-submit-button>
            <span class="btn__label">Send message</span>
            <x-icon name="send" />
        </button>
        <p class="contact-form__note" data-text-reveal>
            Your details are only used to reply to this enquiry. No lists, no spam.
        </p>
    </div>
</form>
