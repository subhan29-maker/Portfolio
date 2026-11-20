<svg
    {{ $attributes->merge([
        'class' => 'brand-mark__svg',
        'viewBox' => '0 0 48 48',
        'fill' => 'none',
        'aria-hidden' => 'true',
        'focusable' => 'false',
    ]) }}
>
    <defs>
        <linearGradient id="subhan-brand-gradient" x1="13" y1="10" x2="36" y2="44" gradientUnits="userSpaceOnUse">
            <stop offset="0" stop-color="var(--cyan)" />
            <stop offset="0.52" stop-color="var(--iris)" />
            <stop offset="1" stop-color="var(--iris)" />
        </linearGradient>
    </defs>
    <path
        d="M33 11H21.25a8.25 8.25 0 0 0 0 16.5h5.5a8.25 8.25 0 1 1 0 16.5H15"
        stroke="url(#subhan-brand-gradient)"
        stroke-width="4.5"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
