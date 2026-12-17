<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * A promotional popup on the website (modal, slide-in or top bar), usually carrying a coupon code that the visitor can copy
 * or have applied to their next checkout. Page, audience and schedule rules are checked on the server; trigger (delay,
 * scroll, exit intent), device and how often it shows are handled in the browser (resources/js/app.js).
 */
class PopupCampaign extends Model
{
    use HasTranslations;

    public const CACHE_KEY = 'geckox.popups';

    public const STYLES = ['modal' => 'Centre modal', 'slide_in' => 'Slide-in (bottom corner)', 'top_bar' => 'Top bar'];

    public const TRIGGERS = ['load' => 'As soon as the page opens', 'delay' => 'After a delay', 'scroll' => 'After scrolling part of the page', 'exit' => 'When the visitor is about to leave (exit intent)'];

    public const FREQUENCIES = ['once' => 'Only once per visitor', 'session' => 'Once per visit (browser session)', 'days' => 'Again after a number of days', 'always' => 'On every page view'];

    protected array $translatable = ['heading', 'body', 'button_label'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'pages' => 'array',
        'exclude_pages' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    /** Does a path ("/", "/products/abc") match the page rules? Patterns: exact paths or "*" wildcards ("/products*"). Empty = every page. */
    public function matchesPath(string $path): bool
    {
        $path = '/'.trim($path, '/');
        $match = fn (array $patterns) => collect($patterns)->contains(fn ($p) => Str::is('/'.trim(trim((string) $p), '/'), $path));
        $pages = array_filter((array) $this->pages, fn ($p) => trim((string) $p) !== '');
        $exclude = array_filter((array) $this->exclude_pages, fn ($p) => trim((string) $p) !== '');

        return (empty($pages) || $match($pages)) && ! $match($exclude);
    }

    /** The popups for this request, best first (cached list; checked per page). */
    public static function forRequest(string $path, bool $signedIn): Collection
    {
        // The cache keeps plain arrays only (it refuses objects), so the rows are stored raw and turned back into models here.
        $rows = Cache::remember(self::CACHE_KEY, 600, fn () => static::query()->live()->with('coupon')->orderByDesc('priority')->orderByDesc('id')->get()
            ->map(fn (self $p) => ['popup' => $p->getAttributes(), 'coupon' => $p->coupon?->getAttributes()])->all());
        $all = collect($rows)->map(function (array $row) {
            $popup = (new static)->newFromBuilder($row['popup']);

            return $popup->setRelation('coupon', $row['coupon'] ? (new Coupon)->newFromBuilder($row['coupon']) : null);
        });

        return $all->filter(fn (self $p) => (! $p->starts_at || $p->starts_at->isPast()) && (! $p->ends_at || $p->ends_at->isFuture())
            && (! $p->coupon || $p->coupon->isLive())
            && match ($p->audience) {
                'guests' => ! $signedIn, 'customers' => $signedIn, default => true
            }
            && $p->matchesPath($path))->values();
    }
}
