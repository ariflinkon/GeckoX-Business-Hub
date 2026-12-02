<?php

use App\Support\Settings;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(Settings::class)->get($key, $default);
    }
}

if (! function_exists('t')) {
    /**
     * Pick the active-locale value from a {"en": "...", "bn": "..."} array.
     * Falls back to English, then to any non-empty value. Plain strings pass through.
     */
    function t(mixed $value, ?string $locale = null): string
    {
        if ($value === null) {
            return '';
        }
        if (! is_array($value)) {
            return (string) $value;
        }
        $locale ??= app()->getLocale();
        foreach ([$locale, 'en', 'bn'] as $l) {
            if (isset($value[$l]) && is_string($value[$l]) && trim($value[$l]) !== '') {
                return $value[$l];
            }
        }

        return '';
    }
}

if (! function_exists('is_bn')) {
    function is_bn(): bool
    {
        return app()->getLocale() === 'bn';
    }
}

if (! function_exists('bn_digits')) {
    function bn_digits(string|int|float|null $value): string
    {
        $value = (string) $value;
        if (! is_bn() || ! setting('locale.bangla_digits', true)) {
            return $value;
        }

        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('current_currency')) {
    function current_currency(): string
    {
        if (! setting('payment.usd_enabled', true)) {
            return 'BDT';
        }

        // 1. the visitor's own choice (৳ / $ switch)  2. their country: Bangladesh → Taka, anywhere else → dollars
        // 3. country unknown: Bangla pages in Taka, English pages in dollars
        if ($chosen = session('currency')) {
            return $chosen;
        }
        $country = request()->attributes->get('country');
        if (request()->attributes->get('bot')) {
            return 'BDT';                       // search engines index the Bangladesh prices
        }
        if ($country) {
            return $country === 'BD' ? 'BDT' : 'USD';
        }

        return is_bn() ? 'BDT' : 'USD';
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount, string $currency = 'BDT'): string
    {
        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;
        if ($currency === 'USD') {
            return '$'.number_format($amount, $decimals);
        }
        // South-Asian grouping: 1,25,000
        $int = (string) (int) floor($amount);
        $last3 = substr($int, -3);
        $rest = substr($int, 0, -3);
        $formatted = $rest !== '' ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3 : $last3;
        if ($decimals) {
            $formatted .= '.'.str_pad((string) round(fmod($amount, 1.0) * 100), 2, '0', STR_PAD_LEFT);
        }

        return '৳'.bn_digits($formatted);
    }
}

if (! function_exists('media')) {
    function media(?string $path, ?string $fallback = null): ?string
    {
        if (! $path) {
            return $fallback;
        }
        if (str_starts_with($path, 'http') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset('uploads/'.ltrim($path, '/'));
    }
}

if (! function_exists('division_name')) {
    function division_name(?string $division): string
    {
        return $division ? t(config("geckox.divisions.$division")) : '';
    }
}

if (! function_exists('localized_url')) {
    function localized_url(string $locale): string
    {
        return request()->fullUrlWithQuery(['lang' => $locale]);
    }
}

if (! function_exists('admin_url')) {
    /** URL inside the admin panel, e.g. admin_url('orders/5/edit'). */
    function admin_url(string $path = ''): string
    {
        return url(trim(config('geckox.admin_path', 'panel'), '/').($path !== '' ? '/'.ltrim($path, '/') : ''));
    }
}

if (! function_exists('heading_html')) {
    /** A heading's text, escaped, with line breaks kept and its closing full stop (. or ।) in the brand colour. */
    function heading_html(?string $text): string
    {
        $html = nl2br(e(trim((string) $text)));

        return preg_replace('/([.।])$/u', '<span class="gx-dot">$1</span>', $html);
    }
}
