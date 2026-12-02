<?php

namespace App\Services;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Models\Broadcast;
use App\Models\Lead;
use App\Models\License;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\Quote;
use App\Models\SmsMessage;
use App\Models\Ticket;
use App\Services\Marketing\Campaigns;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Business numbers for Admin → Reports. Plain queries grouped in PHP so they run the same on MySQL and SQLite. */
class Reports
{
    public const RANGES = [
        'this_month' => 'This month', 'last_month' => 'Last month', '30d' => 'Last 30 days', '90d' => 'Last 90 days',
        'this_year' => 'This year', 'last_year' => 'Last year', '12m' => 'Last 12 months',
    ];

    /** @return array{0:CarbonImmutable,1:CarbonImmutable} */
    public static function period(string $range): array
    {
        $now = CarbonImmutable::now();

        return match ($range) {
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            '30d' => [$now->subDays(29)->startOfDay(), $now->endOfDay()],
            '90d' => [$now->subDays(89)->startOfDay(), $now->endOfDay()],
            'this_year' => [$now->startOfYear(), $now->endOfDay()],
            'last_year' => [$now->subYear()->startOfYear(), $now->subYear()->endOfYear()],
            '12m' => [$now->subMonthsNoOverflow(11)->startOfMonth(), $now->endOfDay()],
            default => [$now->startOfMonth(), $now->endOfDay()],
        };
    }

    /** Orders that were paid in the period (refunded ones included: money came in, refunds are counted separately). */
    public function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Order::with('product:id,name,type')->whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from, $to])
            ->get(['id', 'number', 'product_id', 'quote_id', 'item_name', 'email', 'amount', 'refunded_amount', 'payment_method', 'manual_method', 'is_renewal', 'utm', 'paid_at', 'customer_name']);
    }

    public function summary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = $this->paidOrders($from, $to);
        $gross = (float) $orders->sum('amount');
        $refunds = (float) Order::whereBetween('refunded_at', [$from, $to])->sum('refunded_amount');
        $emails = $orders->pluck('email')->map(fn ($e) => strtolower((string) $e))->unique();
        $returning = $emails->isEmpty() ? 0 : Order::whereIn('payment_status', ['paid', 'refunded'])->where('paid_at', '<', $from)
            ->whereIn('email', $emails->all())->distinct()->count('email');

        // The same length of time just before, for a "vs before" figure.
        $len = $from->diffInSeconds($to);
        $prevGross = (float) Order::whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from->subSeconds((int) $len + 1), $from->subSecond()])->sum('amount');

        return [
            'gross' => $gross, 'refunds' => $refunds, 'net' => $gross - $refunds,
            'orders' => $orders->count(), 'average' => $orders->count() ? $gross / $orders->count() : 0,
            'customers' => $emails->count(), 'new_customers' => $emails->count() - $returning,
            'renewals' => (float) $orders->where('is_renewal', true)->sum('amount'),
            'change' => $prevGross > 0 ? round(($gross - $prevGross) / $prevGross * 100) : null,
        ];
    }

    /** Net revenue for each of the last 12 months, oldest first. */
    public function months(int $count = 12): array
    {
        $start = CarbonImmutable::now()->subMonthsNoOverflow($count - 1)->startOfMonth();
        $in = Order::whereIn('payment_status', ['paid', 'refunded'])->where('paid_at', '>=', $start)->get(['amount', 'paid_at'])
            ->groupBy(fn ($o) => $o->paid_at->format('Y-m'))->map->sum('amount');
        $out = Order::where('refunded_at', '>=', $start)->get(['refunded_amount', 'refunded_at'])
            ->groupBy(fn ($o) => $o->refunded_at->format('Y-m'))->map->sum('refunded_amount');

        return collect(range(0, $count - 1))->map(function ($i) use ($start, $in, $out) {
            $m = $start->addMonthsNoOverflow($i);

            return ['label' => $m->format('M y'), 'gross' => (float) ($in[$m->format('Y-m')] ?? 0), 'net' => (float) ($in[$m->format('Y-m')] ?? 0) - (float) ($out[$m->format('Y-m')] ?? 0)];
        })->all();
    }

    public function byProduct(Collection $orders): array
    {
        return $orders->groupBy(fn (Order $o) => $o->product?->tr('name', 'en') ?? ($o->quote_id ? 'Quotations (services)' : 'Other'))
            ->map(fn ($g, $name) => ['name' => $name, 'orders' => $g->count(), 'revenue' => (float) $g->sum('amount'), 'refunds' => (float) $g->sum('refunded_amount')])
            ->sortByDesc('revenue')->values()->all();
    }

    public function bySource(Collection $orders): array
    {
        return $orders->groupBy(function (Order $o) {
            $u = (array) $o->utm;
            $src = $u['source'] ?? $u['utm_source'] ?? null;
            if (! $src) {
                $src = isset($u['fbclid']) ? 'facebook' : (isset($u['gclid']) ? 'google' : (isset($u['ttclid']) ? 'tiktok' : 'direct / unknown'));
            }

            return strtolower((string) $src).(($c = $u['campaign'] ?? $u['utm_campaign'] ?? null) ? ' · '.$c : '');
        })->map(fn ($g, $name) => ['name' => $name, 'orders' => $g->count(), 'revenue' => (float) $g->sum('amount')])->sortByDesc('revenue')->values()->all();
    }

    /**
     * Campaign and automation messages sent in the period, per channel: sent, delivered (texts), opened (e-mail),
     * clicked and unsubscribed, plus the campaigns with the most clicks.
     */
    public function marketing(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sms = (new MarketingMessage)->getMorphClass();
        $rows = MarketingMessage::query()->where('status', 'sent')->whereBetween('sent_at', [$from, $to])
            ->selectRaw('channel, count(*) as sent, sum(opened_at is not null) as opened, sum(clicked_at is not null) as clicked, sum(unsubscribed_at is not null) as unsubscribed')
            ->groupBy('channel')->get()->keyBy('channel');
        $delivered = SmsMessage::query()->where('related_type', $sms)->whereNotNull('delivered_at')
            ->whereIn('related_id', MarketingMessage::query()->select('id')->where('status', 'sent')->whereBetween('sent_at', [$from, $to]))
            ->selectRaw('channel, count(*) as n')->groupBy('channel')->pluck('n', 'channel');

        $channels = [];
        foreach (Campaigns::CHANNELS as $key => $name) {
            $r = $rows->get($key);
            $sent = (int) ($r->sent ?? 0);
            $channels[] = ['key' => $key, 'name' => $name, 'sent' => $sent, 'delivered' => (int) ($delivered[$key] ?? 0),
                'opened' => (int) ($r->opened ?? 0), 'clicked' => (int) ($r->clicked ?? 0), 'unsubscribed' => (int) ($r->unsubscribed ?? 0)];
        }
        $top = Broadcast::query()->whereBetween('started_at', [$from, $to])
            ->withCount(['messages as sent' => fn ($q) => $q->where('status', 'sent'), 'messages as opened' => fn ($q) => $q->whereNotNull('opened_at'), 'messages as clicked' => fn ($q) => $q->whereNotNull('clicked_at')])
            ->orderByDesc('clicked')->limit(5)->get()
            ->map(fn ($b) => ['name' => $b->name, 'channel' => $b->channel, 'sent' => (int) $b->sent, 'opened' => (int) $b->opened, 'clicked' => (int) $b->clicked, 'url' => BroadcastResource::getUrl('edit', ['record' => $b])])->all();

        return ['channels' => $channels, 'top' => $top];
    }

    public function byMethod(Collection $orders): array
    {
        return $orders->groupBy(fn (Order $o) => $o->payment_method === 'manual' ? ($o->manual_method ?: 'manual') : strtoupper((string) $o->payment_method))
            ->map(fn ($g, $name) => ['name' => $name, 'orders' => $g->count(), 'revenue' => (float) $g->sum('amount')])->sortByDesc('revenue')->values()->all();
    }

    /**
     * Recurring revenue now: every active subscription or fixed-period license spreads what was paid for it over its months.
     * An estimate: it uses the last paid order of each license.
     */
    public function recurring(): array
    {
        $monthly = 0.0;
        $count = 0;
        License::with(['order:id,amount,refunded_amount', 'order.plan:id,license_months,billing_period'])
            ->where('status', 'active')->whereIn('type', ['term', 'subscription'])->where('expires_at', '>', now())
            ->whereNotNull('order_id')->lazyById(500)
            ->each(function (License $l) use (&$monthly, &$count) {
                $months = (int) ($l->term_months ?: $l->order?->plan?->license_months
                    ?: ['monthly' => 1, 'quarterly' => 3, 'half_yearly' => 6, 'yearly' => 12][$l->order?->plan?->billing_period] ?? 0);
                $paid = (float) $l->order?->amount - (float) $l->order?->refunded_amount;
                if ($months > 0 && $paid > 0) {
                    $monthly += $paid / $months;
                    $count++;
                }
            });

        $due = License::with('user:id')->where('status', 'active')->whereIn('type', ['term', 'subscription'])
            ->whereBetween('expires_at', [now(), now()->addDays(30)])->get();
        $dueValue = $due->sum(fn (License $l) => (float) optional($l->renewPlans()->first(), fn ($p) => $p->renewal_price_bdt ?: $p->price_bdt));

        return ['mrr' => round($monthly), 'arr' => round($monthly * 12), 'licenses' => $count, 'due' => $due->count(), 'due_value' => $dueValue];
    }

    public function pipeline(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $leads = Lead::whereBetween('created_at', [$from, $to])->get(['status', 'value', 'source']);
        $closed = Lead::whereBetween('closed_at', [$from, $to])->get(['status', 'value']);
        $won = $closed->where('status', 'won');

        return [
            'new' => $leads->count(),
            'reached' => $leads->whereNotIn('status', ['new'])->count(),
            'proposal' => $leads->whereIn('status', ['proposal', 'won'])->count(),
            'won' => $won->count(), 'lost' => $closed->where('status', 'lost')->count(),
            'won_value' => (float) $won->sum('value'),
            'win_rate' => $closed->count() ? round($won->count() / $closed->count() * 100) : null,
            'open_value' => (float) Lead::open()->sum('value'),
            'sources' => $leads->groupBy(fn ($l) => $l->source ?: 'other')->map->count()->sortDesc()->all(),
            'quotes_sent' => Quote::whereBetween('sent_at', [$from, $to])->count(),
            'quotes_accepted' => Quote::whereBetween('accepted_at', [$from, $to])->count(),
            'quotes_value' => (float) Quote::whereBetween('accepted_at', [$from, $to])->sum('total'),
            'tickets' => Ticket::whereBetween('created_at', [$from, $to])->count(),
            'tickets_open' => Ticket::where('status', 'open')->count(),
        ];
    }
}
