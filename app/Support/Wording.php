<?php

namespace App\Support;

/**
 * Customers who bought a subscription must not read "license": they did not buy one. Products that really come with a
 * license (Excel, desktop, mobile) keep the word. Which one a product is: Product::isSubscription().
 *
 * One rule for the site's own texts and for templates an admin wrote in Outreach → Templates, in both languages.
 */
class Wording
{
    /** The text as a customer of this kind of product should read it. */
    public static function for(bool $subscription, string $text): string
    {
        return $subscription ? self::subscription($text) : $text;
    }

    /** "license" and "license key" → "subscription". Tags, web addresses, {placeholders} and trade licenses stay as they are. */
    public static function subscription(string $text): string
    {
        return (string) preg_replace_callback(
            '~<[^>]*>|\{[^{}]*\}|https?://\S+|trade licen[sc]es?|ট্রেড লাইসেন্স|লাইসেন্সপ্রাপ্ত|\blicen[sc]e(?: key)?(s?)\b|লাইসেন্স(?: (?:কী|কি)(?!\p{L}|\p{M}))?~iu',
            function (array $m): string {
                if (str_starts_with($m[0], 'লাইসেন্স') && $m[0] !== 'লাইসেন্সপ্রাপ্ত') {
                    return 'সাবস্ক্রিপশন';
                }
                if (! preg_match('/^licen[sc]e( key)?s?$/i', $m[0])) {
                    return $m[0];
                }
                $word = 'subscription'.strtolower($m[1] ?? '');

                return match (true) {
                    $m[0] === strtoupper($m[0]) => strtoupper($word),
                    ctype_upper($m[0][0]) => ucfirst($word),
                    default => $word,
                };
            }, $text);
    }
}
