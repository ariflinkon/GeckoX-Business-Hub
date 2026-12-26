<?php

namespace App\Services\Mail;

use App\Models\EmailTemplate;
use App\Services\ToolFace;
use App\Support\Wording;
use Illuminate\Support\Str;

/**
 * Builds a finished e-mail (subject, HTML, text) from a template key: the admin's template when there is an active
 * one (Outreach → Templates → Email), otherwise the built-in design (EmailTemplateLibrary) in the theme chosen in
 * Outreach → Channel Settings → Email. Templates are stored pre-inlined, so sending only fills {placeholders}: no CSS work.
 */
class EmailTemplates
{
    /** Placeholders every e-mail understands. */
    public const GLOBALS = ['name', 'full_name', 'customer_email', 'site_name', 'site_url', 'support_email', 'year', 'preheader'];

    /**
     * @param  array<string, string|null>  $vars  text placeholders (escaped)
     * @param  array<string, string>|callable(array): array<string, string>  $blocks  HTML placeholders; a callable gets the palette
     * @param  array{subject?: ?string, preheader?: ?string, theme?: ?string, footer?: ?string, subscription?: bool}  $defaults  used when the admin has no template; subscription: the e-mail is about one, so it does not say "license"
     * @return array{subject: string, html: string, text: string, theme: string}
     */
    public static function render(string $key, string $locale, array $vars = [], array|callable $blocks = [], array $defaults = []): array
    {
        return self::renderWith(EmailTemplate::active($key), $key, $locale, $vars, $blocks, $defaults);
    }

    /** Like render(), with a given template row (the admin's unsaved form, for the live preview) or null for the built-in design. */
    public static function renderWith(?array $row, string $key, string $locale, array $vars = [], array|callable $blocks = [], array $defaults = []): array
    {
        $locale = in_array($locale, ['bn', 'en'], true) ? $locale : 'bn';
        $face = EmailDesign::face();
        if ($face !== null) {
            // A template from the admin has GeckoX's name and colours written into it.
            [$row, $defaults['theme']] = [null, 'light'];
        }
        $theme = $row['theme'] ?? ($defaults['theme'] ?? null) ?? (string) setting('mail.template_theme', 'light');
        $theme = isset(EmailDesign::THEMES[$theme]) ? $theme : 'light';
        $layout = isset(EmailDesign::LAYOUTS[$row['layout'] ?? '']) ? $row['layout'] : 'card';
        $design = EmailTemplateLibrary::design($key, $locale, $theme);

        $pick = fn (?array $field) => trim((string) ($field[$locale] ?? '')) ?: trim((string) ($field[$locale === 'bn' ? 'en' : 'bn'] ?? ''));
        $doc = $row ? $pick($row['html'] ?? null) : '';
        $subject = ($row ? $pick($row['subject'] ?? null) : '') ?: (filled($defaults['subject'] ?? null) ? (string) $defaults['subject'] : $design['subject']);
        $preheader = ($row ? $pick($row['preheader'] ?? null) : '') ?: (filled($defaults['preheader'] ?? null) ? (string) $defaults['preheader'] : $design['preheader']);

        if ($doc === '') {
            $doc = EmailTemplateLibrary::document($key, $locale, $theme, $layout);
        } elseif (! EmailHtml::isDocument($doc)) {
            $doc = EmailDesign::wrap($doc, $theme, $layout, $locale, '{preheader}', EmailTemplateLibrary::hasFooter($key, $row['category'] ?? null) ? '{unsubscribe_footer}' : null);
        }

        if ($defaults['subscription'] ?? false) {
            [$subject, $preheader, $doc] = array_map(Wording::subscription(...), [$subject, $preheader, $doc]);
        }

        $text = self::globals($vars, $locale);
        $subject = self::fillText($subject, $text);
        $text['preheader'] = self::fillText($preheader, $text);
        $html = EmailHtml::fill($doc, $text, is_callable($blocks) ? $blocks(EmailDesign::palette($theme)) : $blocks);

        return ['subject' => $subject, 'html' => $html, 'text' => EmailHtml::toText($html), 'theme' => $theme] + ($face === null ? [] : ['from_name' => ToolFace::name($face, $locale)]);
    }

    /** Site-wide values plus the caller's (caller wins). */
    public static function globals(array $vars, string $locale): array
    {
        $full = trim((string) ($vars['full_name'] ?? $vars['name'] ?? ''));
        $first = Str::words($full, 1, '') ?: ($locale === 'bn' ? 'আপনি' : 'there');

        return array_map(fn ($v) => (string) $v, array_merge([
            'site_name' => EmailDesign::site($locale),
            'site_url' => EmailDesign::home(),
            'support_email' => (string) (setting('general.support_email') ?: setting('general.email')),
            'year' => now()->format('Y'),
            'customer_email' => '',
        ], $vars, ['name' => $first, 'full_name' => $full ?: $first]));
    }

    /** Placeholders in a subject line: plain text, unknown ones left out. */
    public static function fillText(string $text, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{'.$k.'}'] = (string) $v;
        }

        return trim(preg_replace('/\{[a-z][a-z0-9_]{1,40}\}/', '', strtr($text, $map)));
    }

    /** Placeholders an admin can use in one template. */
    public static function placeholders(string $key): array
    {
        $k = EmailTemplateLibrary::keys()[$key] ?? ['vars' => [], 'blocks' => []];

        return ['text' => array_values(array_unique([...self::GLOBALS, ...$k['vars']])), 'blocks' => $k['blocks']];
    }

    /** Example values for the admin preview and test e-mails. */
    public static function sample(string $key, string $locale = 'bn'): array
    {
        $bn = $locale === 'bn';
        $vars = [
            'full_name' => $bn ? 'রহিম উদ্দিন' : 'Rahim Uddin', 'customer_email' => 'rahim@example.com',
            'order_number' => 'GX-24120017', 'item' => 'GeckoX POS — 1 year', 'amount' => money(2500), 'date' => now()->addDays(7)->translatedFormat('d M Y'),
            'valid_until' => now()->addYear()->format('d M Y'), 'portal_url' => url('/account'), 'order_url' => url('/'), 'invoice_url' => url('/'),
            'products_url' => url('/products'), 'verify_url' => url('/'), 'reset_url' => url('/'), 'expire_minutes' => '60',
            'product' => 'GeckoX POS', 'plan' => $bn ? '১ বছর' : '1 year', 'license' => 'LIC-8F3K2Q', 'days' => '7', 'renew_url' => url('/account'),
            'link' => url('/'), 'coupon' => 'SAVE15', 'quote_number' => 'Q-2612-004', 'category' => $bn ? 'বিজনেস সফটওয়্যার' : 'Business software',
        ];
        $blocks = function (array $p) use ($bn) {
            $label = fn ($en, $b) => $bn ? $b : $en;

            return [
                'license_box' => EmailDesign::label($label('License key', 'লাইসেন্স কী'), $p).EmailDesign::code('GXP-4K9Q-7TZ2-M8RA', $p),
                'download_box' => '',
                'order_summary' => EmailDesign::rows([$label('Order', 'অর্ডার') => 'GX-24120017', $label('Item', 'আইটেম') => 'GeckoX POS', $label('Amount', 'পরিমাণ') => e(money(2500))], $p),
                'message' => EmailDesign::p($label('You started an order but did not finish it. Everything you typed is saved.', 'আপনি অর্ডার শুরু করেছিলেন কিন্তু শেষ করেননি। যা লিখেছিলেন সব সেভ আছে।'), $p),
                'cart_summary' => EmailDesign::rows([$label('Plan', 'প্ল্যান') => $label('1 year', '১ বছর'), $label('Amount', 'পরিমাণ') => e(money(2500))], $p),
                'coupon_box' => self::couponBox('SAVE15', $p, $bn ? 'bn' : 'en'),
                'renew_plans' => '',
                'content' => '',
                'unsubscribe_footer' => '<a href="#" style="color:'.$p['muted'].'">'.($bn ? 'আর ইমেইল চাই না' : 'Unsubscribe').'</a>',
            ];
        };

        return [$vars, $blocks];
    }

    public static function couponBox(?string $code, array $p, string $locale): string
    {
        if (blank($code)) {
            return '';
        }

        return EmailDesign::label($locale === 'bn' ? 'আপনার কুপন কোড' : 'Your coupon code', $p).EmailDesign::code(e(strtoupper($code)), $p);
    }

    /** "Unsubscribe" line (and the open-tracking pixel) at the bottom of campaign and automation e-mails. */
    public static function unsubscribeFooter(string $url, ?string $pixel, array $p, string $locale): string
    {
        $text = $locale === 'bn'
            ? 'আপনি আমাদের তালিকায় আছেন বলে এই ইমেইল পেয়েছেন। <a href="'.e($url).'" style="color:'.$p['muted'].'">আর ইমেইল চাই না</a>'
            : 'You get this because you are on our list. <a href="'.e($url).'" style="color:'.$p['muted'].'">Unsubscribe</a>';

        return $text.($pixel ? '<img src="'.e($pixel).'" width="1" height="1" alt="" style="display:block;border:0;width:1px;height:1px">' : '');
    }
}
