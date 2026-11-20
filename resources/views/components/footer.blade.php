@php
    // Stored values are authoritative, including intentionally empty ones.
    // No configured contact detail is re-introduced after the dashboard has
    // been used to clear it.
    $footerEmail = trim((string) ($profile['email'] ?? ''));
    $footerWhatsapp = trim((string) ($profile['whatsapp'] ?? ''));
    $whatsappNumber = preg_replace('/[^0-9]/', '', $footerWhatsapp);
@endphp

<footer class="site-footer">
    <div class="container footer-inner">
        @if (filled($profile['name'] ?? null))
            <a class="footer-name" href="{{ route('home') }}" aria-label="{{ $profile['name'] }} — home">
                {{ $profile['name'] }}
            </a>
        @endif

        <div class="footer-links">
            @if ($footerEmail !== '')
                <a class="footer-link" href="mailto:{{ $footerEmail }}">
                    <x-icon name="mail" />
                    <span>{{ $footerEmail }}</span>
                </a>
            @endif

            @if ($whatsappNumber !== '')
                <a
                    class="footer-link"
                    href="https://wa.me/{{ $whatsappNumber }}"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <x-icon name="whatsapp" />
                    <span>{{ $footerWhatsapp }}</span>
                </a>
            @endif
        </div>
    </div>
</footer>
