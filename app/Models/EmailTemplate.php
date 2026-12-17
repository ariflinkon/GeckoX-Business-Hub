<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/** The e-mail templates of Outreach → Templates (channel "email"): pre-inlined HTML per language, sent as it is. */
class EmailTemplate extends MessageTemplate
{
    public const CACHE_KEY = 'geckox.email-templates';

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope('email', fn (Builder $q) => $q->where('channel', 'email'));
        static::creating(fn (self $t) => $t->channel = 'email');
    }

    /** The active template for a key, from a small cache (one query per hour at most). */
    public static function active(string $key): ?array
    {
        try {
            $all = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => static::query()->where('is_active', true)->get()
                ->mapWithKeys(fn (self $t) => [$t->key => $t->only(['key', 'category', 'theme', 'layout', 'subject', 'preheader', 'html'])])->all());
        } catch (Throwable) {
            return null; // no table yet
        }

        return $all[$key] ?? null;
    }
}
