<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Service;

/**
 * Structured data (schema.org JSON-LD) built from cached settings, so it costs no queries.
 * Everything comes from Admin → Settings (General / SEO) and the item being shown.
 */
class Seo
{
    public static function orgId(): string
    {
        return url('/').'#organization';
    }

    /** The business: Organization + local professional service (address, hours, trade license). */
    public static function organization(): array
    {
        $name = t(setting('general.site_name'));
        $phone = setting('general.phone');
        $tl = setting('general.trade_license_no');
        $days = array_values(array_filter((array) setting('general.open_days', [])));
        $lat = setting('general.latitude');
        $lng = setting('general.longitude');

        $org = [
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => self::orgId(),
            'name' => $name,
            'legalName' => setting('general.legal_name') ?: null,
            'url' => url('/'),
            'logo' => media(setting('general.logo')) ?? asset('favicon.svg'),
            'image' => media(setting('seo.og_image')) ?? media(setting('general.logo')) ?? asset('favicon.svg'),
            'description' => t(setting('seo.description')) ?: null,
            'slogan' => t(setting('general.tagline')) ?: null,
            'email' => setting('general.email'),
            'telephone' => $phone ? preg_replace('/[^\d+]/', '', (string) $phone) : null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => setting('general.street') ?: t(setting('general.address'), 'en'),
                'addressLocality' => setting('general.city'),
                'addressRegion' => setting('general.region'),
                'postalCode' => setting('general.postal_code'),
                'addressCountry' => 'BD',
            ]),
            'geo' => ($lat && $lng) ? ['@type' => 'GeoCoordinates', 'latitude' => (float) $lat, 'longitude' => (float) $lng] : null,
            'hasMap' => setting('general.map_url') ?: null,
            'openingHoursSpecification' => $days && setting('general.opens') && setting('general.closes') ? [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $days,
                'opens' => setting('general.opens'),
                'closes' => setting('general.closes'),
            ]] : null,
            'identifier' => $tl ? [
                '@type' => 'PropertyValue',
                'propertyID' => 'Trade License',
                'value' => $tl,
                'description' => t(setting('general.trade_license_authority'), 'en') ?: null,
            ] : null,
            'areaServed' => 'BD',
            'currenciesAccepted' => setting('payment.usd_enabled') ? 'BDT, USD' : 'BDT',
            'paymentAccepted' => self::paymentMethods() ?: null,
            'sameAs' => collect(setting('general.socials', []))->pluck('url')->filter()->values()->all() ?: null,
            'department' => collect(config('geckox.divisions'))->map(fn ($n, $key) => [
                '@type' => 'Organization', 'name' => t($n), 'url' => url('/'.$key),
            ])->values()->all(),
        ];

        return self::clean($org);
    }

    /** Payment methods actually switched on in Admin → Settings → Payments. */
    protected static function paymentMethods(): string
    {
        $m = setting('payment.eps_enabled') ? ['Credit card', 'Debit card', 'Mobile banking'] : [];
        if (setting('payment.manual_enabled')) {
            $m = array_merge($m, collect(setting('payment.manual_methods', []))->pluck('name')->filter()->all());
        }

        return implode(', ', array_unique($m));
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'url' => url('/'),
            'name' => t(setting('general.site_name')),
            'inLanguage' => ['en', 'bn'],
            'publisher' => ['@id' => self::orgId()],
        ];
    }

    /** @param array<int, array{0:string,1:string}> $items [name, url] from the home page down. */
    public static function breadcrumbs(array $items): array
    {
        $items = array_merge([[__('site.nav.home'), url('/')]], $items);

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($it, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1],
            ])->all(),
        ];
    }

    /** A product with its active plans as offers (prices in the visitor's currency). */
    public static function product(Product $product): array
    {
        $currency = config('geckox.locales.'.app()->getLocale().'.currency');
        $offers = $product->activePlans->map(function ($plan) use ($product, $currency) {
            $p = $plan->priceFor($currency);

            return self::clean([
                '@type' => 'Offer',
                'name' => $plan->tr('name'),
                'price' => number_format($p['amount'], 2, '.', ''),
                'priceCurrency' => $p['currency'],
                'availability' => 'https://schema.org/InStock',
                'url' => $product->url().'#pricing',
                'seller' => ['@id' => self::orgId()],
            ]);
        })->filter(fn ($o) => (float) $o['price'] > 0)->values();

        $offer = match (true) {
            $offers->count() > 1 => [
                '@type' => 'AggregateOffer',
                'lowPrice' => $offers->min(fn ($o) => (float) $o['price']),
                'highPrice' => $offers->max(fn ($o) => (float) $o['price']),
                'priceCurrency' => $offers->first()['priceCurrency'],
                'offerCount' => $offers->count(),
                'offers' => $offers->all(),
            ],
            $offers->count() === 1 => $offers->first(),
            default => null,
        };
        if (! $offer) {
            return []; // Google rejects a Product without offers, reviews or ratings: leave it out until a price is set.
        }

        return self::clean([
            '@type' => 'Product',
            '@id' => $product->url().'#product',
            'name' => $product->tr('name'),
            'description' => $product->tr('tagline') ?: null,
            'image' => media($product->cover) ?? media($product->logo),
            'url' => $product->url(),
            'sku' => $product->license_product_code ?: $product->slug,
            'category' => 'Software',
            'brand' => ['@type' => 'Brand', 'name' => t(setting('general.site_name'))],
            'offers' => $offer,
        ]);
    }

    public static function service(Service $service): array
    {
        return self::clean([
            '@type' => 'Service',
            'name' => $service->tr('title'),
            'description' => $service->tr('excerpt') ?: null,
            'image' => media($service->image),
            'url' => $service->url(),
            'provider' => ['@id' => self::orgId()],
            'areaServed' => 'BD',
        ]);
    }

    /** One <script type="application/ld+json"> holding a @graph. */
    public static function script(array ...$nodes): string
    {
        $json = json_encode(['@context' => 'https://schema.org', '@graph' => array_values(array_filter($nodes))],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);

        return '<script type="application/ld+json">'.$json.'</script>';
    }

    protected static function clean(array $data): array
    {
        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
