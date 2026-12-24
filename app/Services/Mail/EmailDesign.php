<?php

namespace App\Services\Mail;

use App\Services\ToolFace;
use Closure;

/**
 * The look of GeckoX e-mails: light and dark versions of two layouts, written as small inline-styled tables that
 * render fast in Gmail, Outlook, Apple Mail and phones (no external CSS, fonts, scripts or images besides the logo).
 *
 * Layouts: "card" (white card on a soft background, brand bar on top) and "minimal" (plain page, left aligned).
 * Themes: "light" and "dark". Everything a template needs (headings, text, buttons, key boxes, tables) is built by
 * the helpers here with the palette of the chosen theme, so a light and a dark template look right in both.
 */
class EmailDesign
{
    public const THEMES = ['light' => 'Light', 'dark' => 'Dark'];

    public const LAYOUTS = ['card' => 'Card', 'minimal' => 'Minimal'];

    public const FONT = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,'Noto Sans Bengali',sans-serif";

    /** @var array<string, mixed>|null the look of an online tool while its mail is made (see App\Services\ToolFace) */
    private static ?array $face = null;

    /**
     * Makes a mail with the name, logo and colours of an online tool, or with GeckoX's own for null.
     *
     * @template T
     *
     * @param  array<string, mixed>|null  $face
     * @param  Closure(): T  $make
     * @return T
     */
    public static function as(?array $face, Closure $make): mixed
    {
        [$before, self::$face] = [self::$face, $face];
        try {
            return $make();
        } finally {
            self::$face = $before;
        }
    }

    /** @return array<string, mixed>|null */
    public static function face(): ?array
    {
        return self::$face;
    }

    public static function site(string $locale): string
    {
        return self::$face ? ToolFace::name(self::$face, $locale) : (t(setting('general.site_name'), $locale) ?: (string) config('app.name'));
    }

    public static function home(): string
    {
        return self::$face ? ToolFace::home(self::$face) : url('/');
    }

    /** @return array{bg:string, card:string, ink:string, muted:string, line:string, soft:string, accent:string, link:string, on:string, theme:string} */
    public static function palette(string $theme = 'light'): array
    {
        if (self::$face) {
            $own = self::$face['colours'];

            return ['bg' => $own['ground'], 'card' => '#FFFFFF', 'ink' => $own['ink'], 'muted' => self::mix($own['ink'], '#FFFFFF', 0.35), 'line' => self::mix($own['ink'], '#FFFFFF', 0.87), 'soft' => $own['ground'],
                'accent' => $own['main'], 'link' => $own['main'], 'on' => '#FFFFFF', 'theme' => 'light'];
        }
        $primary = self::hex((string) setting('theme.primary', '#2A4E45')) ?? '#2A4E45';

        return $theme === 'dark'
            ? ['bg' => '#0D1110', 'card' => '#161C1A', 'ink' => '#EEF2EF', 'muted' => '#A1ABA7', 'line' => '#26302D', 'soft' => '#1E2623',
                'accent' => self::mix($primary, '#FFFFFF', 0.25), 'link' => self::mix($primary, '#FFFFFF', 0.55), 'on' => '#FFFFFF', 'theme' => 'dark']
            : ['bg' => '#F3F5F1', 'card' => '#FFFFFF', 'ink' => '#0B0D0C', 'muted' => '#5A625F', 'line' => '#E5E8E3', 'soft' => '#F7F9F2',
                'accent' => $primary, 'link' => $primary, 'on' => '#FFFFFF', 'theme' => 'light'];
    }

    /** The whole e-mail document around the body. */
    public static function wrap(string $body, string $theme = 'light', string $layout = 'card', string $locale = 'bn', ?string $preheader = null, ?string $footer = null): string
    {
        $p = self::palette($theme);
        $site = e(self::site($locale));
        $url = e(self::home());
        $address = e(t(setting('general.address'), $locale));
        $support = e((string) (setting('general.support_email') ?: setting('general.email')));
        $font = self::FONT;
        $pre = $preheader ? '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">'.e($preheader).'&#8199;&#65279;&#847;</div>' : '';
        $foot = $footer ?? '';
        $meta = '<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="'.($theme === 'dark' ? 'dark' : 'light').'"><meta name="supported-color-schemes" content="light dark">';

        // Mail programs show no SVG, so a tool sends a PNG for this place. Without one its name stands there.
        $logo = self::$face['pictures']['mail'] ?? null;
        $name = $logo ? '<img src="'.e($logo).'" alt="'.$site.'" height="36" style="display:block;border:0;height:36px;width:auto;max-width:240px">' : $site;
        $brand = '<a href="'.$url.'" style="color:'.$p['ink'].';text-decoration:none;font-weight:700;font-size:18px;letter-spacing:-.01em">'.$name.'</a>';
        $footHtml = '<p style="margin:0;font-size:12px;line-height:19px;color:'.$p['muted'].'">'.$site.($address !== '' ? ' · '.$address : '').($support !== '' ? '<br><a href="mailto:'.$support.'" style="color:'.$p['muted'].'">'.$support.'</a>' : '').($foot !== '' ? '<br>'.$foot : '').'</p>';

        if ($layout === 'minimal') {
            $inner = '<tr><td style="padding:28px 24px 8px">'.$brand.'</td></tr>'
                .'<tr><td style="padding:16px 24px 8px;border-top:3px solid '.$p['accent'].'">'.$body.'</td></tr>'
                .'<tr><td style="padding:20px 24px 32px;border-top:1px solid '.$p['line'].'">'.$footHtml.'</td></tr>';
            $outerBg = $p['card'];
        } else {
            $inner = '<tr><td style="padding:28px 8px 16px">'.$brand.'</td></tr>'
                .'<tr><td style="background:'.$p['card'].';border-radius:14px;border-top:4px solid '.$p['accent'].';padding:30px 28px">'.$body.'</td></tr>'
                .'<tr><td style="padding:18px 8px 32px;text-align:center">'.$footHtml.'</td></tr>';
            $outerBg = $p['bg'];
        }

        return '<!DOCTYPE html><html lang="'.e($locale).'"><head>'.$meta.'<title>'.$site.'</title></head>'
            .'<body style="margin:0;padding:0;background:'.$outerBg.';color:'.$p['ink'].';font-family:'.$font.';-webkit-text-size-adjust:100%">'.$pre
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:'.$outerBg.'"><tr><td align="center" style="padding:0 12px">'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:580px;color:'.$p['ink'].';font-family:'.$font.'">'.$inner.'</table>'
            .'</td></tr></table></body></html>';
    }

    // ------------------------------------------------------------------ building blocks

    public static function h1(string $text, array $p): string
    {
        return '<h1 style="margin:0 0 14px;font-size:22px;line-height:30px;font-weight:700;color:'.$p['ink'].'">'.$text.'</h1>';
    }

    public static function label(string $text, array $p): string
    {
        return '<p style="margin:0 0 8px;font-size:12px;line-height:16px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:'.$p['link'].'">'.$text.'</p>';
    }

    public static function p(string $text, array $p, bool $muted = false): string
    {
        return '<p style="margin:0 0 14px;font-size:15px;line-height:24px;color:'.($muted ? $p['muted'] : $p['ink']).'">'.$text.'</p>';
    }

    public static function small(string $text, array $p): string
    {
        return '<p style="margin:0 0 12px;font-size:13px;line-height:20px;color:'.$p['muted'].'">'.$text.'</p>';
    }

    public static function button(string $label, string $url, array $p, bool $secondary = false): string
    {
        $style = $secondary
            ? 'display:inline-block;color:'.$p['ink'].';text-decoration:none;font-weight:600;font-size:15px;line-height:20px;padding:12px 22px;border-radius:8px;border:1px solid '.$p['line']
            : 'display:inline-block;background:'.$p['accent'].';color:'.$p['on'].';text-decoration:none;font-weight:600;font-size:15px;line-height:20px;padding:13px 24px;border-radius:8px';

        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 20px"><tr><td><a href="'.$url.'" style="'.$style.'">'.$label.'</a></td></tr></table>';
    }

    public static function box(string $html, array $p): string
    {
        return '<div style="background:'.$p['soft'].';border-radius:10px;padding:16px 18px;margin:0 0 18px;color:'.$p['ink'].';font-size:14px;line-height:22px">'.$html.'</div>';
    }

    /** A license key or coupon code, easy to copy. */
    public static function code(string $code, array $p): string
    {
        return '<div style="font-family:Consolas,Menlo,monospace;font-size:16px;line-height:24px;background:'.$p['soft'].';border:1px dashed '.$p['accent'].';border-radius:8px;padding:12px 14px;word-break:break-all;margin:0 0 18px;color:'.$p['ink'].'">'.$code.'</div>';
    }

    /** @param  array<string, string>  $rows  label => value (both already escaped) */
    public static function rows(array $rows, array $p): string
    {
        $html = '';
        foreach ($rows as $label => $value) {
            $html .= '<tr><td style="padding:9px 0;border-bottom:1px solid '.$p['line'].';font-size:14px;line-height:20px;color:'.$p['muted'].';width:42%">'.$label.'</td>'
                .'<td style="padding:9px 0;border-bottom:1px solid '.$p['line'].';font-size:14px;line-height:20px;color:'.$p['ink'].';text-align:right">'.$value.'</td></tr>';
        }

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px">'.$html.'</table>';
    }

    public static function divider(array $p): string
    {
        return '<div style="border-top:1px solid '.$p['line'].';margin:22px 0;height:0;line-height:0;font-size:0">&nbsp;</div>';
    }

    // ------------------------------------------------------------------ colour helpers

    protected static function hex(string $value): ?string
    {
        $value = trim($value);

        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtoupper($value) : null;
    }

    /** Mix two #RRGGBB colours: $amount of $with into $base. */
    public static function mix(string $base, string $with, float $amount): string
    {
        $a = sscanf($base, '#%02x%02x%02x');
        $b = sscanf($with, '#%02x%02x%02x');

        return sprintf('#%02X%02X%02X', ...array_map(fn ($i) => (int) round($a[$i] + ($b[$i] - $a[$i]) * $amount), [0, 1, 2]));
    }
}
