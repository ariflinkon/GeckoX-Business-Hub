<?php

namespace App\Services;

use App\Models\Product;
use App\Support\PageCache;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * An online tool can have a name, a logo and colours of its own ("face" in config/tools.php). What a customer meets on the way into that
 * tool then shows those instead of GeckoX's: sign-in, first setup and the mails about the account and its order. In My account the logo stands
 * beside the licence. The shop (product page, checkout, order) always keeps GeckoX's own menu, logo and footer.
 *
 * The tool keeps its face and answers site/face. An administrator changes it on Catalog, Software, the tool, Branding, and that takes effect
 * here at once. Without an answer the last one counts, and before the first one the values in config/tools.php.
 */
class ToolFace
{
    private const SECONDS = 60;

    private const PICTURES = ['light', 'dark', 'icon', 'favicon', 'mail', 'mark'];

    /** Sign-in pages show the face of the tool the visitor came from. */
    private const SIGN_IN = ['login', 'register', 'password.*', 'verification.*', 'social.*', 'second-step', 'second-step.*'];

    public function __construct(protected OnlineTools $tools) {}

    public static function has(?string $code): bool
    {
        return OnlineTools::is($code) && is_array(config("tools.$code.face"));
    }

    /** @return array{code: string, names: array{bn: string, en: string}, titles: array{bn: string, en: string}, pictures: array<string, string|null>, colours: array<string, string>}|null null for GeckoX's own look */
    public function current(): ?array
    {
        return $this->of($this->fromRequest());
    }

    /** @return array{code: string, names: array{bn: string, en: string}, titles: array{bn: string, en: string}, pictures: array<string, string|null>, colours: array<string, string>}|null */
    public function of(?string $code): ?array
    {
        if (! self::has($code)) {
            return null;
        }
        $kept = Cache::get("tool-face:$code");
        if ($this->tools->ready($code) && (! is_array($kept) || $kept['at'] <= time() - self::SECONDS)) {
            try {
                $kept = $this->keep($code, $this->tools->call($code, 'site/face', [], 3));
            } catch (Throwable $e) {
                Log::info("Online tool $code did not tell its name and logo: ".$e->getMessage());
                // Not asked again on every page while it is silent.
                $kept = $this->store($code, $kept['data'] ?? []);
            }
        }

        return $this->whole($code, is_array($kept) ? $kept['data'] : []);
    }

    /**
     * What the tool just answered counts from now on.
     *
     * @param  array<string, mixed>  $answer
     * @return array{at: int, data: array<string, mixed>}
     */
    public function keep(string $code, array $answer): array
    {
        return $this->store($code, array_intersect_key($answer, array_flip(['name', 'name_en', 'title', 'title_en', 'pictures', 'colours'])));
    }

    /** @param array{names: array<string, string>} $face */
    public static function name(array $face, ?string $locale = null): string
    {
        return $face['names'][($locale ?? app()->getLocale()) === 'en' ? 'en' : 'bn'];
    }

    /** What the tab of the browser says after the name of the page. */
    public static function title(array $face): string
    {
        return $face['titles'][app()->getLocale() === 'en' ? 'en' : 'bn'];
    }

    /** Where the logo leads: the product page, or the tool itself while the product is hidden. */
    public static function home(array $face): string
    {
        return Product::where('license_product_code', $face['code'])->where('is_active', true)->first()?->url() ?? OnlineTools::url($face['code']);
    }

    /** The small picture for the browser tab. */
    public static function favicon(array $face): string
    {
        return $face['pictures']['favicon'] ?? $face['pictures']['icon'] ?? $face['pictures']['mark'] ?? asset("images/tools/{$face['code']}.svg");
    }

    /** The small picture beside the name of the tool. */
    public static function icon(array $face): string
    {
        return $face['pictures']['icon'] ?? $face['pictures']['favicon'] ?? $face['pictures']['mark'] ?? asset("images/tools/{$face['code']}.svg");
    }

    /** @param array<string, mixed> $data @return array{at: int, data: array<string, mixed>} */
    private function store(string $code, array $data): array
    {
        $kept = ['at' => time(), 'data' => $data];
        $before = Cache::get("tool-face:$code");
        Cache::forever("tool-face:$code", $kept);
        // Public pages are kept whole, with the old logo in them.
        ($before['data'] ?? []) === $data || PageCache::flush();

        return $kept;
    }

    /** @param array<string, mixed> $data @return array{code: string, names: array{bn: string, en: string}, titles: array{bn: string, en: string}, pictures: array<string, string|null>, colours: array<string, string>} */
    private function whole(string $code, array $data): array
    {
        $own = config("tools.$code.face");
        $text = fn (mixed $value, string $else): string => is_string($value) && trim($value) !== '' ? trim($value) : $else;
        $pictures = $colours = [];
        foreach (self::PICTURES as $picture) {
            $address = $data['pictures'][$picture] ?? null;
            $pictures[$picture] = is_string($address) && preg_match('#^https?://#', $address) ? $address : null;
        }
        foreach ($own['colours'] as $colour => $value) {
            // They are written into a style sheet.
            $sent = $data['colours'][$colour] ?? null;
            $colours[$colour] = is_string($sent) && preg_match('/^#[0-9a-f]{6}$/i', $sent) ? $sent : $value;
        }

        $names = ['bn' => $text($data['name'] ?? null, $own['name']), 'en' => $text($data['name_en'] ?? null, $own['name_en'])];

        return ['code' => $code, 'names' => $names, 'titles' => ['bn' => $text($data['title'] ?? null, $names['bn']), 'en' => $text($data['title_en'] ?? null, $names['en'])], 'pictures' => $pictures, 'colours' => $colours];
    }

    private function fromRequest(): ?string
    {
        $request = request();
        if ($request->routeIs('tools.*')) {
            return (string) $request->route('tool');
        }
        if (! $request->routeIs(...self::SIGN_IN)) {
            return null;
        }
        // Links in e-mails are often opened in another browser, so they name the tool themselves.
        $named = $request->query('tool');

        return is_string($named) && self::has($named) ? $named : ($request->hasSession() ? self::ofPath((string) $request->session()->get('url.intended')) : null);
    }

    /** The tool behind the page somebody wanted to open before they had to sign in. */
    private static function ofPath(string $url): ?string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');

        return preg_match('#(?:^|/)tools/([a-z0-9-]+)(?:/|$)#', $path, $found) ? $found[1] : null;
    }

    /** Remembers for a visitor who came with a link from an e-mail where they were going. */
    public function resume(): void
    {
        $face = $this->current();
        if ($face !== null && request()->hasSession() && ! request()->session()->has('url.intended')) {
            request()->session()->put('url.intended', URL::route('tools.start', $face['code']));
        }
    }
}
