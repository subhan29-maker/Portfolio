<ul class="contact-channels">
    @if (filled($profile['email']))
        <li class="contact-channel">
            <span class="contact-channel__icon" aria-hidden="true">
                <x-icon name="mail" />
            </span>
            <span>
                <span class="contact-channel__label">Email</span>
                <a class="contact-channel__value" href="mailto:{{ $profile['email'] }}">{{ $profile['email'] }}</a>
            </span>
        </li>
    @endif

    @if (filled($profile['whatsapp'] ?? null))
        <li class="contact-channel">
            <span class="contact-channel__icon" aria-hidden="true">
                <x-icon name="whatsapp" />
            </span>
            <span>
                <span class="contact-channel__label">WhatsApp</span>
                <a
                    class="contact-channel__value"
                    href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $profile['whatsapp']) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                >{{ $profile['whatsapp'] }}</a>
            </span>
        </li>
    @endif

    @if (filled($profile['phone']))
        <li class="contact-channel">
            <span class="contact-channel__icon" aria-hidden="true">
                <x-icon name="phone" />
            </span>
            <span>
                <span class="contact-channel__label">Phone</span>
                <a class="contact-channel__value" href="tel:{{ preg_replace('/[^0-9+]/', '', $profile['phone']) }}">{{ $profile['phone'] }}</a>
            </span>
        </li>
    @endif

    @if (filled($profile['location']))
        <li class="contact-channel">
            <span class="contact-channel__icon" aria-hidden="true">
                <x-icon name="map-pin" />
            </span>
            <span>
                <span class="contact-channel__label">Location</span>
                <span class="contact-channel__value">{{ $profile['location'] }}</span>
            </span>
        </li>
    @endif

    @if (filled($contactContent['meta'] ?? null))
        <li class="contact-channel">
            <span class="contact-channel__icon" aria-hidden="true">
                <x-icon name="clock" />
            </span>
            <span>
                <span class="contact-channel__label">Response time</span>
                <span class="contact-channel__value">{{ $contactContent['meta'] }}</span>
            </span>
        </li>
    @endif
</ul>
