<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Site-wide settings stored as one JSON document per group
 * (general, theme, locale, tracking, payment, license, seo, mail).
 * Read with setting('theme.primary'); defaults live in config/geckox.php.
 */
class Settings
{
    protected ?array $cache = null;

    public const CACHE_KEY = 'geckox.settings';

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $stored = [];
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')
                    ->map(fn ($v) => json_decode((string) $v, true) ?? [])
                    ->all();
            });
        } catch (Throwable) {
            $stored = [];
        }

        return $this->cache = self::merge(config('geckox.defaults', []), $stored);
    }

    /** Like array_replace_recursive, except that a saved list (e.g. reminder steps) replaces the default list whole. */
    public static function merge(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            $defaults[$key] = is_array($value) && ! array_is_list($value) && is_array($defaults[$key] ?? null) && ! array_is_list($defaults[$key])
                ? self::merge($defaults[$key], $value)
                : $value;
        }

        return $defaults;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = Arr::get($this->all(), $key);

        return ($value === null || $value === '') ? $default : $value;
    }

    public function group(string $group): array
    {
        return (array) ($this->all()[$group] ?? []);
    }

    public function setGroup(string $group, array $values): void
    {
        Setting::updateOrCreate(['key' => $group], ['value' => json_encode($values, JSON_UNESCAPED_UNICODE)]);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->cache = null;
    }
}
