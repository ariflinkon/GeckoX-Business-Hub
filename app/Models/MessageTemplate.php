<?php

namespace App\Models;

use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Templates\TemplateCatalog;
use App\Services\Templates\TextTemplateLibrary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * One template in Outreach → Templates, for one channel (WhatsApp, SMS or e-mail).
 *
 * Built-in templates are keyed like the ready-made library (EmailTemplateLibrary, TextTemplateLibrary) and start empty:
 * an empty field means "the built-in wording". Own templates have a "custom_…" key, a name and a category.
 * E-mail keeps pre-inlined HTML per language; SMS and WhatsApp keep a text per language in "body".
 */
class MessageTemplate extends Model
{
    public const CACHE_KEY = 'geckox.message-templates';

    protected $table = 'message_templates';

    protected $guarded = ['id'];

    protected $attributes = ['channel' => 'email', 'theme' => 'light', 'layout' => 'card', 'is_active' => true];

    protected $casts = ['subject' => 'array', 'preheader' => 'array', 'html' => 'array', 'body' => 'array', 'is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (self $t) {
            if (blank($t->key)) {
                $t->key = 'custom_'.Str::slug((string) $t->name, '_').'_'.Str::lower(Str::random(4));
                $t->key = mb_substr($t->key, 0, 60);
            }
        });
        $forget = function () {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(EmailTemplate::CACHE_KEY);
        };
        static::saved($forget);
        static::deleted($forget);
    }

    public function scopeChannel(Builder $query, string $channel): Builder
    {
        return $query->where('channel', $channel);
    }

    public function isCustom(): bool
    {
        return ! isset(TemplateCatalog::library($this->channel)[$this->key]);
    }

    public function label(): string
    {
        return $this->name ?: (TemplateCatalog::library($this->channel)[$this->key]['label'] ?? $this->key);
    }

    public function categoryKey(): string
    {
        return $this->category ?: (TemplateCatalog::library($this->channel)[$this->key]['category'] ?? TemplateCatalog::CUSTOM);
    }

    /** The text of an SMS / WhatsApp template in a language: own text, else the other language's own text, else the built-in. */
    public function text(string $locale = 'bn'): string
    {
        $own = trim((string) ($this->body[$locale] ?? '')) ?: trim((string) ($this->body[$locale === 'bn' ? 'en' : 'bn'] ?? ''));

        return $own !== '' ? $own : TextTemplateLibrary::text($this->channel, $this->key, $locale);
    }

    /**
     * The template choices for a channel (built-in and own, active only), key => label, grouped by category.
     *
     * @param  list<string>|null  $categories  only these categories
     * @return array<string, array<string, string>>
     */
    public static function options(string $channel, ?array $categories = null, array $except = []): array
    {
        $rows = collect(TemplateCatalog::library($channel))->map(fn ($t, $key) => ['key' => $key, 'label' => $t['label'], 'category' => $t['category']]);
        try {
            $stored = static::query()->where('channel', $channel)->get();
            $off = $stored->where('is_active', false)->pluck('key')->flip();
            $rows = $rows->reject(fn ($r) => isset($off[$r['key']]));
            $stored->filter(fn (self $t) => $t->is_active && $t->isCustom())
                ->each(function (self $t) use (&$rows) {
                    $rows[$t->key] = ['key' => $t->key, 'label' => $t->label(), 'category' => $t->categoryKey()];
                });
        } catch (Throwable) {
            // no table yet
        }

        return $rows->reject(fn ($r) => in_array($r['key'], $except, true) || ($categories !== null && ! in_array($r['category'], $categories, true)))
            ->groupBy(fn ($r) => TemplateCatalog::CATEGORIES[$r['category']] ?? 'Other')
            ->map(fn ($group) => $group->pluck('label', 'key')->all())->all();
    }

    /** The text of an SMS / WhatsApp template by key, in a language ('' when it is unknown or switched off). One cached query. */
    public static function textFor(string $channel, ?string $key, string $locale = 'bn'): string
    {
        if (blank($key)) {
            return '';
        }
        try {
            $all = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => static::query()->where('channel', '!=', 'email')->get()
                ->mapWithKeys(fn (self $t) => [$t->channel.':'.$t->key => $t->only(['channel', 'key', 'body', 'is_active'])])->all());
        } catch (Throwable) {
            $all = [];
        }
        $row = $all[$channel.':'.$key] ?? null;
        if ($row && ! $row['is_active']) {
            return '';
        }
        $t = new static(['channel' => $channel, 'key' => $key, 'body' => $row['body'] ?? null]);

        return $t->text($locale === 'en' ? 'en' : 'bn');
    }

    /** One template in the JSON export format. */
    public function toExport(): array
    {
        return array_filter([
            'channel' => $this->channel,
            'key' => $this->key,
            'name' => $this->name,
            'category' => $this->category,
            'active' => $this->is_active,
            'theme' => $this->channel === 'email' ? $this->theme : null,
            'layout' => $this->channel === 'email' ? $this->layout : null,
            'subject' => $this->subject,
            'preheader' => $this->preheader,
            'html' => $this->html,
            'body' => $this->body,
        ], fn ($v) => $v !== null);
    }

    /** One row for every built-in template of a channel, so all of them are listed (an empty row = the built-in wording). */
    public static function ensureRows(?string $channel = null): void
    {
        foreach ($channel ? [$channel] : array_keys(TemplateCatalog::CHANNELS) as $c) {
            $have = static::query()->where('channel', $c)->pluck('key')->flip();
            foreach (array_keys(TemplateCatalog::library($c)) as $key) {
                if (! isset($have[$key])) {
                    static::create(['channel' => $c, 'key' => $key, 'theme' => (string) setting('mail.template_theme', 'light'), 'layout' => 'card', 'is_active' => true]);
                }
            }
        }
    }
}
