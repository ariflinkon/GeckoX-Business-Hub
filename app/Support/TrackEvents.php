<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Plan;
use App\Models\User;
use App\Services\Tracking;
use Illuminate\Support\Collection;

/**
 * Every ad and analytics event the site sends, and what each one is called on Meta, TikTok and Google Analytics 4.
 * Events are written once in Meta's shape (value, currency, content_ids, contents…) and turned into each platform's
 * own parameters here (server) and in pixels-head.blade.php (browser). Admin → Settings → Tracking turns events on or off.
 */
class TrackEvents
{
    /**
     * name => [label, meta, tiktok, ga4]. Meta names outside its standard list go out as custom events;
     * null means the platform has no such event, so it is not sent there.
     */
    public const MAP = [
        'ViewContent' => ['Product or plan viewed', 'ViewContent', 'ViewContent', 'view_item'],
        'ViewCategory' => ['Product list or category viewed', 'ViewCategory', null, 'view_item_list'],
        'Search' => ['Site search', 'Search', 'Search', 'search'],
        'AddToCart' => ['Plan chosen (buy button)', 'AddToCart', 'AddToCart', 'add_to_cart'],
        'InitiateCheckout' => ['Checkout opened', 'InitiateCheckout', 'InitiateCheckout', 'begin_checkout'],
        'AddPaymentInfo' => ['Order form sent to payment', 'AddPaymentInfo', 'AddPaymentInfo', 'add_payment_info'],
        'Purchase' => ['Payment received', 'Purchase', 'CompletePayment', 'purchase'],
        'StartTrial' => ['Trial started', 'StartTrial', 'StartTrial', 'start_trial'],
        'Subscribe' => ['Paid subscription started', 'Subscribe', 'Subscribe', 'subscribe'],
        'Lead' => ['Enquiry or quote request', 'Lead', 'SubmitForm', 'generate_lead'],
        'CompleteRegistration' => ['Account created', 'CompleteRegistration', 'CompleteRegistration', 'sign_up'],
        'Login' => ['Signed in', 'Login', null, 'login'],
        'Contact' => ['Phone, WhatsApp or e-mail link tapped', 'Contact', 'Contact', 'contact'],
        'Refund' => ['Refund (Google Analytics only)', null, null, 'refund'],
    ];

    /** Meta's standard events; anything else is sent with trackCustom. */
    public const META_STANDARD = ['ViewContent', 'Search', 'AddToCart', 'InitiateCheckout', 'AddPaymentInfo', 'Purchase', 'StartTrial', 'Subscribe', 'Lead', 'CompleteRegistration', 'Contact'];

    /** Periods that renew, so a paid order on them is also a subscription. */
    protected const RECURRING = ['monthly', 'quarterly', 'half_yearly', 'yearly'];

    public static function enabled(string $event): bool
    {
        $on = setting('tracking.events');

        return isset(self::MAP[$event]) && (! is_array($on) || in_array($event, $on, true));
    }

    public static function options(): array
    {
        return collect(self::MAP)->mapWithKeys(fn ($row, $name) => [$name => $name.' · '.$row[0]])->all();
    }

    /** One plan as an event line. Values are in BDT: that is what EPS and bKash actually charge. */
    public static function item(Plan $plan, ?float $price = null): array
    {
        $plan->loadMissing('product.category');
        $product = $plan->product;

        return array_filter([
            'id' => (string) $plan->id,
            'quantity' => 1,
            'item_price' => round($price ?? (float) $plan->price_bdt, 2),
            'name' => $product?->tr('name', 'en'),
            'variant' => $plan->tr('name', 'en').' · '.$plan->billing_period,
            'category' => $product?->category?->tr('name', 'en') ?: ($product?->type === 'package' ? 'Service package' : 'Software'),
            'brand' => t(setting('general.site_name')) ?: 'GeckoX',
        ], fn ($v) => $v !== null && $v !== '');
    }

    public static function plan(Plan $plan, array $extra = [], ?float $value = null): array
    {
        $item = self::item($plan, $value);

        return array_merge([
            'value' => $item['item_price'],
            'currency' => 'BDT',
            'content_ids' => [$item['id']],
            'content_name' => trim(($item['name'] ?? '').' — '.$plan->tr('name', 'en'), ' —'),
            'content_type' => 'product',
            'content_category' => $item['category'] ?? null,
            'contents' => [$item],
            'num_items' => 1,
        ], $extra);
    }

    /** A list of plans (product list, category page). */
    public static function plans(Collection $plans, string $listName): array
    {
        $items = $plans->filter()->values()->map(fn (Plan $p) => self::item($p))->all();

        return [
            'content_ids' => array_column($items, 'id'),
            'content_type' => 'product',
            'content_category' => $listName,
            'contents' => $items,
            'num_items' => count($items),
        ];
    }

    public static function order(Order $order, ?float $value = null): array
    {
        $value ??= (float) $order->amount;
        $data = $order->plan ? self::plan($order->plan, [], $value) : [
            'value' => $value, 'currency' => $order->currency ?: 'BDT', 'content_ids' => [(string) $order->plan_id],
            'content_name' => $order->item_name, 'content_type' => 'product', 'num_items' => 1,
        ];

        return array_merge($data, ['currency' => $order->currency ?: 'BDT', 'order_id' => $order->number]);
    }

    /** Extra events a paid order stands for: a trial, or the start of a renewing plan. name => event id. */
    public static function orderExtras(Order $order): array
    {
        $plan = $order->plan;
        if (! $plan || $order->renew_license_id || $order->is_renewal || $order->change_license_id) {
            return [];
        }
        if ($plan->is_trial) {
            return ['StartTrial' => 'trial-'.$order->number];
        }

        return in_array($plan->billing_period, self::RECURRING, true) && (float) $order->amount > 0 ? ['Subscribe' => 'sub-'.$order->number] : [];
    }

    /** A new account: browser pixel on the next page plus the server copy with the same event id. */
    public static function registered(User $user, string $method): void
    {
        $id = 'reg-'.$user->id;
        $data = ['content_name' => 'Customer account', 'status' => 'registered', 'method' => $method, 'currency' => 'BDT', 'value' => 0];
        Tracking::flash('CompleteRegistration', $data, $id);
        app(Tracking::class)->send('CompleteRegistration', ['email' => $user->email, 'phone' => $user->phone, 'name' => $user->name, 'id' => $user->id], $data, $id);
    }

    public static function signedIn(string $method): void
    {
        Tracking::flash('Login', ['method' => $method]);
    }

    /* ---- Per-platform parameters (server side; the browser twin is in pixels-head) ---- */

    public static function forMeta(array $d): array
    {
        if (isset($d['contents'])) {
            $d['contents'] = array_map(fn ($i) => array_filter(['id' => $i['id'] ?? null, 'quantity' => $i['quantity'] ?? 1, 'item_price' => $i['item_price'] ?? null], fn ($v) => $v !== null), $d['contents']);
        }
        unset($d['method']);

        return array_filter($d, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    public static function forTikTok(array $d): array
    {
        return array_filter([
            'value' => $d['value'] ?? null,
            'currency' => $d['currency'] ?? null,
            'content_type' => 'product',
            'contents' => isset($d['contents']) ? array_map(fn ($i) => array_filter([
                'content_id' => $i['id'] ?? null, 'content_name' => $i['name'] ?? null, 'content_category' => $i['category'] ?? null,
                'quantity' => $i['quantity'] ?? 1, 'price' => $i['item_price'] ?? null,
            ], fn ($v) => $v !== null), $d['contents']) : null,
            'query' => $d['search_string'] ?? null,
            'description' => $d['content_name'] ?? null,
            'order_id' => $d['order_id'] ?? null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    public static function forGa4(array $d, ?string $eventId = null): array
    {
        return array_filter([
            'currency' => $d['currency'] ?? null,
            'value' => $d['value'] ?? null,
            'transaction_id' => $d['order_id'] ?? $eventId,
            'items' => isset($d['contents']) ? array_map(fn ($i) => array_filter([
                'item_id' => $i['id'] ?? null, 'item_name' => $i['name'] ?? null, 'item_category' => $i['category'] ?? null,
                'item_variant' => $i['variant'] ?? null, 'item_brand' => $i['brand'] ?? null, 'price' => $i['item_price'] ?? null, 'quantity' => $i['quantity'] ?? 1,
            ], fn ($v) => $v !== null), $d['contents']) : null,
            'item_list_name' => $d['content_category'] ?? null,
            'search_term' => $d['search_string'] ?? null,
            'method' => $d['method'] ?? null,
            'payment_type' => $d['payment_type'] ?? null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
