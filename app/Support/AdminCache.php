<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Short-lived cache for admin numbers (dashboard widgets, menu badges), so the panel does not repeat the same counts
 * on every page. Any new or changed order, lead, ticket, quote, cart or message clears it at once, so nothing goes stale.
 */
class AdminCache
{
    public const SECONDS = 120;

    /** Models whose changes show up on the dashboard or in a menu badge. */
    public const WATCH = [
        \App\Models\Order::class, \App\Models\Lead::class, \App\Models\Ticket::class, \App\Models\Quote::class,
        \App\Models\CheckoutCart::class, \App\Models\SmsMessage::class, \App\Models\TrackingEvent::class,
    ];

    public static function remember(string $key, Closure $value): mixed
    {
        return Cache::remember('admin:'.static::version().':'.$key, self::SECONDS, $value);
    }

    public static function bump(): void
    {
        Cache::forever('admin:version', static::version() + 1);
    }

    protected static function version(): int
    {
        return (int) Cache::get('admin:version', 1);
    }
}
