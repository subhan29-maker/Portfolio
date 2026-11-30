@php
    // Use the current request host so structured data follows the site the
    // visitor is actually browsing, including local and staging origins.
    $siteUrl = url('/');
    $identity = trim(implode(' — ', array_filter([
        trim((string) ($profile['name'] ?? '')),
        trim((string) ($profile['role'] ?? '')),
    ])));
    $person = [
        '@type' => 'Person',
        'name' => $profile['name'] ?? null,
        'url' => $siteUrl,
        'jobTitle' => $profile['role'] ?? '',
    ];
    if (filled($profile['email'] ?? null)) {
        $person['email'] = $profile['email'];
    }
    $socials = array_values(array_filter([
        $profile['github'] ?? null,
        $profile['linkedin'] ?? null,
        $profile['x'] ?? null,
    ]));

    if ($socials !== []) {
        $person['sameAs'] = $socials;
    }
    $website = [
        '@type' => 'WebSite',
        'name' => $identity,
        'url' => $siteUrl,
        'author' => ['@id' => $siteUrl.'#person'],
    ];
    $webpage = [
        '@type' => 'WebPage',
        'name' => View::hasSection('title')
            ? trim(html_entity_decode(View::yieldContent('title'), ENT_QUOTES | ENT_HTML5, 'UTF-8').' — '.($profile['name'] ?? ''), ' —')
            : $identity,
        'url' => url()->current(),
        'description' => trim(html_entity_decode(View::yieldContent('meta_description'), ENT_QUOTES | ENT_HTML5, 'UTF-8')),
    ];
    $graph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            array_merge(['@id' => $siteUrl.'#person'], array_filter($person)),
            array_merge(['@id' => $siteUrl.'#website'], array_filter($website)),
            array_merge(['@type' => 'WebPage'], array_filter($webpage)),
        ],
    ];
@endphp
<script type="application/ld+json" nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">{!! json_encode($graph, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) !!}</script>
