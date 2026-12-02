<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Self-hosts the fonts picked in Admin → Appearance.
 *
 * On save it downloads the WOFF2 files once from Google Fonts (only the latin, latin-ext and bengali
 * subsets, variable files where the family has them) into public/fonts/gx and stores the
 *
 * @font-face rules in the theme settings. Pages then inline those rules, so a visitor makes no
 * request to Google, nothing blocks rendering, and the browser fetches only the subsets a page uses.
 */
class FontKit
{
    /** Folder under public/ (tests use their own, so they never touch the live files). */
    public static function dir(): string
    {
        return trim((string) config('geckox.font_dir', 'fonts/gx'), '/');
    }

    // English fonts need Latin; Bangla fonts are only used for Bengali glyphs (Latin words in Bangla text
    // fall through to the English font, which the page already has).
    protected const LATIN = ['latin', 'latin-ext'];

    protected const BENGALI = ['bengali'];

    // Google serves WOFF2 with unicode-range subsets only to a modern browser.
    protected const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36';

    /** The families the current theme needs, with the mono font used for keys and codes. */
    public static function families(array $theme): array
    {
        return array_values(array_unique(array_filter([
            $theme['font_display_en'] ?? null, $theme['font_body_en'] ?? null,
            $theme['font_display_bn'] ?? null, $theme['font_body_bn'] ?? null,
            'JetBrains Mono',
        ])));
    }

    /**
     * Download the fonts and save the @font-face CSS into the theme settings.
     *
     * @return array{css:string, preload:array<string,string>, files:int}
     */
    public function build(?array $theme = null): array
    {
        $theme ??= app(Settings::class)->group('theme');
        $dir = public_path(self::dir());
        File::ensureDirectoryExists($dir);

        $css = [];
        $files = [];
        $first = []; // family => [subset => public url] for preloading
        $bangla = array_filter([$theme['font_display_bn'] ?? null, $theme['font_body_bn'] ?? null]);
        $latin = array_filter([$theme['font_display_en'] ?? null, $theme['font_body_en'] ?? null, 'JetBrains Mono']);
        foreach (self::families($theme) as $family) {
            $subsets = array_merge(in_array($family, $latin, true) ? self::LATIN : [], in_array($family, $bangla, true) ? self::BENGALI : []);
            foreach ($this->faces($family, $subsets) as $face) {
                $name = substr(sha1($face['src']), 0, 16).'.woff2';
                $path = $dir.'/'.$name;
                if (! is_file($path)) {
                    $body = Http::timeout(20)->withHeaders(['User-Agent' => self::UA])->get($face['src'])->throw()->body();
                    if (strlen($body) < 100 || ! str_starts_with($body, 'wOF2')) {
                        throw new RuntimeException("Font file for $family is not WOFF2.");
                    }
                    File::put($path, $body);
                }
                $files[] = $name;
                $url = '/'.self::dir().'/'.$name;
                $first[$family][$face['subset']] ??= $url;
                $css[] = "@font-face{font-family:'".str_replace("'", '', $family)."';font-style:normal;font-weight:{$face['weight']};font-display:swap;src:url($url) format('woff2');unicode-range:{$face['range']}}";
            }
        }

        // Remove files no longer used by any picked font.
        foreach (File::files($dir) as $f) {
            if (! in_array($f->getFilename(), $files, true)) {
                File::delete($f->getPathname());
            }
        }

        $preload = array_filter([
            'en' => $first[$theme['font_body_en'] ?? '']['latin'] ?? null,
            'bn' => $first[$theme['font_body_bn'] ?? '']['bengali'] ?? null,
        ]);

        return ['css' => implode("\n", $css), 'preload' => $preload, 'files' => count(array_unique($files))];
    }

    /** Build and store; on failure keep the site working with the Google Fonts link. */
    public function rebuild(?array $theme = null): ?string
    {
        try {
            $out = $this->build($theme);
            $this->store(['font_faces' => $out['css'], 'font_preload' => $out['preload'], 'font_families' => self::families($theme ?? app(Settings::class)->group('theme'))]);

            return null;
        } catch (Throwable $e) {
            Log::warning('Font self-hosting failed: '.$e->getMessage());
            $this->store(['font_faces' => null, 'font_preload' => [], 'font_families' => []]);

            return $e->getMessage();
        }
    }

    protected function store(array $values): void
    {
        $stored = json_decode((string) Setting::where('key', 'theme')->value('value'), true) ?: [];
        app(Settings::class)->setGroup('theme', array_replace($stored, $values));
    }

    /** @return array<int, array{subset:string, weight:string, range:string, src:string}> */
    protected function faces(string $family, array $subsets): array
    {
        $q = 'https://fonts.googleapis.com/css2?family='.str_replace(' ', '+', $family);
        $res = Http::timeout(15)->withHeaders(['User-Agent' => self::UA])->get($q.':wght@400..700&display=swap');
        if (! $res->successful()) { // not a variable font: ask for the weights the site uses
            $res = Http::timeout(15)->withHeaders(['User-Agent' => self::UA])->get($q.':wght@400;500;600;700&display=swap')->throw();
        }

        preg_match_all('#/\*\s*([a-z-]+)\s*\*/\s*@font-face\s*\{(.*?)\}#s', $res->body(), $m, PREG_SET_ORDER);
        $faces = [];
        foreach ($m as [, $subset, $rule]) {
            if (! in_array($subset, $subsets, true)) {
                continue;
            }
            preg_match('#font-weight:\s*([0-9 ]+);#', $rule, $w);
            preg_match('#src:\s*url\(([^)]+)\)\s*format\([\'"]woff2[\'"]\)#', $rule, $s);
            preg_match('#unicode-range:\s*([^;]+);#', $rule, $r);
            if (! empty($s[1]) && ! empty($r[1])) {
                $faces[] = ['subset' => $subset, 'weight' => trim($w[1] ?? '400'), 'range' => trim($r[1]), 'src' => $s[1]];
            }
        }
        if (! $faces) {
            throw new RuntimeException("Google Fonts has no WOFF2 files for $family.");
        }

        return $faces;
    }
}
