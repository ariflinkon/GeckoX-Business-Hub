<?php

namespace App\Services\Marketing;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;

/**
 * Turns segment rules into a contact query.
 *
 * Rules: who (sources, any), tags (any), exclude_tags, products (bought any), bought (yes|no),
 * no_order_days (no purchase in that many days), locale (bn|en), consent (opted_in | customers).
 * Unsubscribed people are always left out.
 */
class Audience
{
    public function query(array $rules, string $channel = 'email'): Builder
    {
        $q = Contact::query()->whereNull('unsubscribed_at');
        $channel === 'email' ? $q->whereNotNull('email') : $q->whereNotNull('phone');

        // Consent: people who opted in; "customers" also reaches buyers who never opted out.
        ($rules['consent'] ?? 'opted_in') === 'customers'
            ? $q->where(fn ($q) => $q->where('email_opt_in', true)->orWhere('orders_count', '>', 0))
            : $q->where('email_opt_in', true);

        if ($who = array_filter((array) ($rules['who'] ?? []))) {
            $q->where(fn ($q) => collect($who)->each(fn ($s) => $q->orWhereJsonContains('sources', $s)));
        }
        if ($tags = array_filter((array) ($rules['tags'] ?? []))) {
            $q->where(fn ($q) => collect($tags)->each(fn ($t) => $q->orWhereJsonContains('tags', $t)));
        }
        foreach (array_filter((array) ($rules['exclude_tags'] ?? [])) as $t) {
            $q->where(fn ($q) => $q->whereNull('tags')->orWhereJsonDoesntContain('tags', $t));
        }
        if ($products = array_filter((array) ($rules['products'] ?? []))) {
            $q->whereExists(fn ($o) => $o->selectRaw(1)->from('orders')->whereNull('orders.deleted_at')->where('payment_status', 'paid')->whereIn('product_id', $products)
                ->where(fn ($w) => $w->whereColumn('orders.email', 'contacts.email')->orWhere(fn ($w) => $w->whereNotNull('contacts.user_id')->whereColumn('orders.user_id', 'contacts.user_id'))));
        }
        match ($rules['bought'] ?? null) {
            'yes' => $q->where('orders_count', '>', 0),
            'no' => $q->where('orders_count', 0),
            default => null,
        };
        if ($days = (int) ($rules['no_order_days'] ?? 0)) {
            $q->where('orders_count', '>', 0)->where('last_order_at', '<', now()->subDays($days));
        }
        if (in_array($rules['locale'] ?? null, ['bn', 'en'], true)) {
            $q->where('locale', $rules['locale']);
        }

        return $q;
    }
}
