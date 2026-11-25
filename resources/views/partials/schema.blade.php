<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => t(setting('general.site_name')),
    'url' => url('/'),
    'logo' => media(setting('general.logo')) ?? asset('favicon.svg'),
    'email' => setting('general.email'),
    'telephone' => setting('general.phone'),
    'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'BD', 'streetAddress' => t(setting('general.address'), 'en')],
    'sameAs' => collect(setting('general.socials', []))->pluck('url')->filter()->values()->all(),
    'subOrganization' => [
        ['@type' => 'Organization', 'name' => 'GeckoX Studio', 'description' => 'Performance marketing: Meta, Google and TikTok ads'],
        ['@type' => 'Organization', 'name' => 'GeckoX Technology', 'description' => 'Web, app and SaaS development'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
