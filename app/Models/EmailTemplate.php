<?php

namespace App\Models;

use App\Services\Mail\EmailTemplateLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** An admin-edited e-mail (Outreach → Email templates): pre-inlined HTML per language, sent as it is. */
class EmailTemplate extends Model
{
    public const CACHE_KEY = 'geckox.email-templates';

    protected $guarded = ['id'];

    protected $attributes = ['theme' => 'light', 'layout' => 'card', 'is_active' => true];

    protected $casts = ['subject' => 'array', 'preheader' => 'array', 'html' => 'array', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** The active template for a key, from a small cache (one query per hour at most). */
    public static function active(string $key): ?array
    {
        try {
            $all = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => static::query()->where('is_active', true)->get()
                ->mapWithKeys(fn (self $t) => [$t->key => $t->only(['key', 'theme', 'layout', 'subject', 'preheader', 'html'])])->all());
        } catch (Throwable) {
            return null; // no table yet
        }

        return $all[$key] ?? null;
    }

    public function label(): string
    {
        return EmailTemplateLibrary::keys()[$this->key]['label'] ?? $this->key;
    }

    /** One template in the JSON export format. */
    public function toExport(): array
    {
        return [
            'key' => $this->key,
            'active' => $this->is_active,
            'theme' => $this->theme,
            'layout' => $this->layout,
            'subject' => $this->subject,
            'preheader' => $this->preheader,
            'html' => $this->html,
        ];
    }
}
