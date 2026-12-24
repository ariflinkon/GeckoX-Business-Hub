<?php

namespace App\Services;

use App\Support\Settings;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * An online tool with 'fonts' in config/tools.php uses the fonts of this website. They are sent when they change in Admin, Theme & colours,
 * and once an hour, in case the tool was silent just then. The files stay here: the tools run on the same domain.
 */
class ToolFonts
{
    public function __construct(protected OnlineTools $tools, protected Settings $settings) {}

    /** @return list<string> the tools that did not take them */
    public function send(): array
    {
        $fonts = $this->fonts();
        $silent = [];
        foreach ($fonts === null ? [] : array_keys((array) config('tools')) as $code) {
            if (! config("tools.$code.fonts") || ! $this->tools->ready($code)) {
                continue;
            }
            try {
                $this->tools->call($code, 'site/fonts', $fonts, 5);
            } catch (Throwable $e) {
                Log::warning("Online tool $code did not take the fonts: ".$e->getMessage());
                $silent[] = $code;
            }
        }

        return $silent;
    }

    /**
     * English before Bangla: a Bangla file holds only Bangla letters.
     *
     * @return array{text: list<string>, heads: list<string>, faces: list<array{family: string, weight: string, range: string, file: string}>}|null null while the files are not on this site
     */
    public function fonts(): ?array
    {
        $theme = $this->settings->group('theme');
        if (empty($theme['font_faces']) || ($theme['font_families'] ?? []) !== FontKit::families($theme)) {
            return null;
        }
        $names = fn (string $part): array => array_values(array_unique(array_filter([$theme["font_{$part}_en"] ?? null, $theme["font_{$part}_bn"] ?? null])));
        $text = $names('body');
        $heads = $names('display');
        preg_match_all("#@font-face\{font-family:'([^']+)';font-style:normal;font-weight:([\d ]+);font-display:swap;src:url\(([^)]+)\) format\('woff2'\);unicode-range:([^}]+)\}#", $theme['font_faces'], $found, PREG_SET_ORDER);
        $faces = [];
        foreach ($found as [, $family, $weight, $file, $range]) {
            if (in_array($family, [...$text, ...$heads], true)) {
                $faces[] = compact('family', 'weight', 'range', 'file');
            }
        }

        return $faces === [] ? null : compact('text', 'heads', 'faces');
    }
}
