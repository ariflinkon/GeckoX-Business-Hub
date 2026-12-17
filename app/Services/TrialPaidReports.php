<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Admin → Sales & Orders → Trial & paid reports. Trials come from free-trial orders on the website and from trial licenses
 * started in the apps (License Server); a trial counts as converted when the license server says so or when the same
 * customer later paid for the same product. Paid figures are per currency, split into licenses, other products and services,
 * and into new sales and renewals. Plain queries grouped in PHP so they run the same on MySQL and SQLite.
 */
class TrialPaidReports
{
    /**
     * One row per trial started in the period.
     *
     * @return Collection<int, array{source:string, product_id:?int, product:string, customer:string, email:string, user_id:?int, started_at:CarbonImmutable, expires_at:?CarbonImmutable, state:string, converted_at:?CarbonImmutable, days_to_convert:?int}>
     */
    public function trials(CarbonImmutable $from, CarbonImmutable $to, ?int $productId = null): Collection
    {
        $now = CarbonImmutable::now();
        $products = Product::query()->get(['id', 'name', 'license_product_code']);
        $byCode = $products->filter(fn ($p) => $p->license_product_code)->keyBy('license_product_code');
        $name = fn (?int $id) => $id ? ($products->firstWhere('id', $id)?->tr('name', 'en') ?? 'Product #'.$id) : 'Unknown product';

        $orders = Order::query()->with('plan:id,is_trial,duration_days,billing_period')
            ->whereHas('plan', fn ($q) => $q->where('is_trial', true))
            ->whereIn('payment_status', ['paid', 'refunded'])
            ->whereBetween('created_at', [$from, $to])
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->get(['id', 'user_id', 'product_id', 'plan_id', 'customer_name', 'email', 'license_ref', 'license_status', 'license_expires_at', 'paid_at', 'created_at']);

        $rows = $orders->map(function (Order $o) use ($name) {
            $start = CarbonImmutable::parse($o->paid_at ?? $o->created_at);
            $days = $o->plan?->durationDays();

            return [
                'source' => 'website', 'order_id' => $o->id, 'license_id' => $o->license_ref, 'product_id' => $o->product_id, 'product' => $name($o->product_id),
                'customer' => (string) $o->customer_name, 'email' => strtolower((string) $o->email), 'user_id' => $o->user_id, 'started_at' => $start,
                'expires_at' => $o->license_expires_at ? CarbonImmutable::parse($o->license_expires_at) : ($days ? $start->addDays($days) : null),
                'license_status' => $o->license_status,
            ];
        });

        // Trials started inside the apps (no website order, or an order that is not a trial order).
        $trialOrderIds = $orders->pluck('id')->all();
        $licenses = License::query()->with('user:id,name,email')->where('type', 'trial')
            ->where(fn ($q) => $q->whereNull('order_id')->orWhereNotIn('order_id', $trialOrderIds ?: [0]))
            ->where(fn ($q) => $q->whereBetween('issued_at', [$from, $to])->orWhere(fn ($q) => $q->whereNull('issued_at')->whereBetween('created_at', [$from, $to])))
            ->get();
        foreach ($licenses as $l) {
            $pid = $byCode->get($l->product_code)?->id;
            if ($productId && $pid !== $productId) {
                continue;
            }
            $rows->push([
                'source' => 'app', 'order_id' => null, 'license_id' => $l->license_id, 'product_id' => $pid, 'product' => $pid ? $name($pid) : ($l->product_name ?: $l->product_code),
                'customer' => (string) $l->user?->name, 'email' => strtolower((string) $l->user?->email), 'user_id' => $l->user_id,
                'started_at' => CarbonImmutable::parse($l->issued_at ?? $l->created_at), 'expires_at' => $l->expires_at ? CarbonImmutable::parse($l->expires_at) : null,
                'license_status' => $l->status,
            ]);
        }

        // Converted: the license server marked the trial license converted, or the customer later paid for the same product.
        $converted = License::query()->where('type', 'trial')->where('status', 'converted')->pluck('updated_at', 'license_id');
        $emails = $rows->pluck('email')->filter()->unique()->values()->all();
        $users = $rows->pluck('user_id')->filter()->unique()->values()->all();
        $paid = Order::query()->whereIn('payment_status', ['paid', 'refunded'])->where('amount', '>', 0)
            ->whereDoesntHave('plan', fn ($q) => $q->where('is_trial', true))
            ->where(fn ($q) => $q->whereIn('email', $emails ?: ['-'])->orWhereIn('user_id', $users ?: [0]))
            ->get(['user_id', 'email', 'product_id', 'paid_at']);

        return $rows->map(function (array $r) use ($paid, $converted, $now) {
            $later = $paid->filter(fn ($o) => $o->product_id === $r['product_id'] && $o->paid_at && $o->paid_at->greaterThanOrEqualTo($r['started_at'])
                && (($r['user_id'] && $o->user_id === $r['user_id']) || ($r['email'] !== '' && strtolower((string) $o->email) === $r['email'])))
                ->sortBy('paid_at')->first();
            $convertedAt = $later?->paid_at ? CarbonImmutable::parse($later->paid_at)
                : (($r['license_id'] && $converted->has($r['license_id'])) ? CarbonImmutable::parse($converted[$r['license_id']]) : null);
            if ($convertedAt === null && ($r['license_status'] ?? null) === 'converted') {
                $convertedAt = $r['started_at'];
            }
            $state = match (true) {
                $convertedAt !== null => 'converted',
                in_array($r['license_status'] ?? null, ['expired', 'revoked'], true), $r['expires_at'] && $r['expires_at']->isBefore($now) => 'expired',
                default => 'active',
            };

            return $r + ['state' => $state, 'converted_at' => $convertedAt,
                'days_to_convert' => $convertedAt ? (int) max(0, $r['started_at']->diffInDays($convertedAt)) : null];
        })->sortByDesc('started_at')->values();
    }

    /** Totals and the per-product breakdown for the trial report. */
    public function trialSummary(Collection $trials): array
    {
        $count = fn (Collection $c, string $state) => $c->where('state', $state)->count();
        $byProduct = $trials->groupBy('product')->map(fn ($g, $name) => [
            'name' => $name, 'trials' => $g->count(), 'active' => $count($g, 'active'), 'expired' => $count($g, 'expired'),
            'converted' => $count($g, 'converted'), 'rate' => $g->count() ? round($count($g, 'converted') / $g->count() * 100, 1) : 0,
        ])->sortByDesc('trials')->values()->all();
        $days = $trials->pluck('days_to_convert')->filter(fn ($d) => $d !== null);

        return [
            'total' => $trials->count(), 'active' => $count($trials, 'active'), 'expired' => $count($trials, 'expired'),
            'converted' => $count($trials, 'converted'),
            'rate' => $trials->count() ? round($count($trials, 'converted') / $trials->count() * 100, 1) : 0,
            'avg_days' => $days->isEmpty() ? null : round($days->avg(), 1),
            'website' => $trials->where('source', 'website')->count(), 'app' => $trials->where('source', 'app')->count(),
            'products' => $byProduct,
        ];
    }

    /** Paid orders in the period (refunded ones included; trials and free orders left out). */
    public function paidOrders(CarbonImmutable $from, CarbonImmutable $to, ?int $productId = null): Collection
    {
        return Order::query()->with(['product:id,name,type,delivery', 'plan:id,is_trial'])
            ->whereIn('payment_status', ['paid', 'refunded'])->where('amount', '>', 0)
            ->whereBetween('paid_at', [$from, $to])
            ->where(fn ($q) => $q->whereNull('plan_id')->orWhereDoesntHave('plan', fn ($p) => $p->where('is_trial', true)))
            ->when($productId, fn ($q) => $q->where('product_id', $productId))
            ->orderByDesc('paid_at')
            ->get(['id', 'number', 'kind', 'product_id', 'plan_id', 'quote_id', 'item_name', 'customer_name', 'email', 'currency', 'amount', 'refunded_amount', 'discount', 'coupon_code', 'is_renewal', 'payment_method', 'manual_method', 'paid_at']);
    }

    /** licenses | products | services */
    public static function kindOf(Order $o): string
    {
        if ($o->kind === 'service' || $o->quote_id) {
            return 'services';
        }

        return $o->product?->sellsLicense() ? 'licenses' : 'products';
    }

    public function paidSummary(Collection $orders): array
    {
        $byCurrency = fn (Collection $c, string $field = 'amount') => $c->groupBy(fn ($o) => $o->currency ?: 'BDT')->map(fn ($g) => (float) $g->sum($field))->filter()->sortKeys()->all();
        $kinds = collect(['licenses' => 'Paid licenses', 'products' => 'Other products', 'services' => 'Services'])
            ->map(function ($label, $kind) use ($orders, $byCurrency) {
                $g = $orders->filter(fn ($o) => self::kindOf($o) === $kind);

                return ['label' => $label, 'orders' => $g->count(), 'revenue' => $byCurrency($g)];
            })->all();
        $split = function (bool $renewal) use ($orders, $byCurrency) {
            $g = $orders->filter(fn ($o) => (bool) $o->is_renewal === $renewal);

            return ['orders' => $g->count(), 'revenue' => $byCurrency($g)];
        };

        $byProduct = $orders->groupBy(fn (Order $o) => $o->product?->tr('name', 'en') ?? ($o->quote_id ? 'Quotations (services)' : 'Other'))
            ->map(fn ($g, $name) => [
                'name' => $name, 'orders' => $g->count(), 'new' => $g->where('is_renewal', false)->count(), 'renewals' => $g->where('is_renewal', true)->count(),
                'revenue' => $byCurrency($g), 'refunds' => (float) $g->sum('refunded_amount'),
            ])->sortByDesc(fn ($r) => array_sum($r['revenue']))->values()->all();

        return [
            'orders' => $orders->count(), 'revenue' => $byCurrency($orders), 'refunds' => $byCurrency($orders, 'refunded_amount'),
            'discounts' => $byCurrency($orders, 'discount'),
            'customers' => $orders->pluck('email')->map(fn ($e) => strtolower((string) $e))->unique()->count(),
            'kinds' => $kinds, 'new' => $split(false), 'renewals' => $split(true), 'products' => $byProduct,
        ];
    }
}
