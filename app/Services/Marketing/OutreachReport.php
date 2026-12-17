<?php

namespace App\Services\Marketing;

use App\Models\Automation;
use App\Models\Broadcast;
use App\Models\CheckoutCart;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\SmsMessage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The numbers behind Outreach → Reports: every campaign and automation message in a period, per channel and per
 * campaign / automation. E-mail results come from the message itself (sent, opened, clicked, unsubscribed, bought);
 * SMS and WhatsApp delivery comes from the phones and WhatsApp numbers (delivered, seen, failed), clicks from the
 * tracked short links, and purchases from orders paid within a few days of a message.
 */
class OutreachReport
{
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];

    /** Blank totals for one channel or source. */
    public static function blank(): array
    {
        return ['messages' => 0, 'sent' => 0, 'delivered' => 0, 'failed' => 0, 'skipped' => 0, 'waiting' => 0, 'opened' => 0, 'seen' => 0,
            'clicked' => 0, 'unsubscribed' => 0, 'orders' => 0, 'revenue' => 0.0];
    }

    /**
     * One row per campaign and automation with messages in the period.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function sources(?CarbonImmutable $from, ?CarbonImmutable $to, ?string $channel = null, ?string $kind = null): Collection
    {
        $mm = (new MarketingMessage)->getTable();
        $base = MarketingMessage::query()
            ->when($from, fn ($q) => $q->where("$mm.created_at", '>=', $from))
            ->when($to, fn ($q) => $q->where("$mm.created_at", '<=', $to))
            ->when($channel, fn ($q) => $q->where("$mm.channel", $channel))
            ->when($kind === 'campaign', fn ($q) => $q->whereNotNull("$mm.broadcast_id"))
            ->when($kind === 'automation', fn ($q) => $q->whereNotNull("$mm.automation_id"))
            ->where(fn ($q) => $q->whereNotNull("$mm.broadcast_id")->orWhereNotNull("$mm.automation_id"));

        $rows = (clone $base)->selectRaw("$mm.channel, $mm.broadcast_id, $mm.automation_id, count(*) as messages,
                sum($mm.status = 'queued') as waiting, sum($mm.status = 'skipped') as skipped, sum($mm.status = 'failed') as failed_mm,
                sum($mm.sent_at is not null) as handed, sum($mm.opened_at is not null) as opened, sum($mm.clicked_at is not null) as clicked,
                sum($mm.unsubscribed_at is not null) as unsubscribed")
            ->groupBy("$mm.channel", "$mm.broadcast_id", "$mm.automation_id")->get();

        // Texts: what the phones and WhatsApp numbers reported.
        $sms = (new SmsMessage)->getTable();
        $texts = (clone $base)->whereIn("$mm.channel", ['sms', 'whatsapp'])
            ->join($sms, fn ($j) => $j->on("$sms.related_id", '=', "$mm.id")->where("$sms.related_type", (new MarketingMessage)->getMorphClass()))
            ->selectRaw("$mm.channel, $mm.broadcast_id, $mm.automation_id, sum($sms.sent_at is not null) as sent, sum($sms.delivered_at is not null) as delivered,
                sum($sms.read_at is not null) as seen, sum($sms.status = 'failed') as failed")
            ->groupBy("$mm.channel", "$mm.broadcast_id", "$mm.automation_id")->get()
            ->keyBy(fn ($r) => $r->channel.'|'.$r->broadcast_id.'|'.$r->automation_id);

        // Purchases: e-mails carry the order themselves; texts through the SMS / WhatsApp message.
        $orderPairs = (clone $base)->where("$mm.channel", 'email')->whereNotNull("$mm.order_id")
            ->select(["$mm.channel", "$mm.broadcast_id", "$mm.automation_id", "$mm.order_id"])->distinct()->get()
            ->concat((clone $base)->whereIn("$mm.channel", ['sms', 'whatsapp'])
                ->join($sms, fn ($j) => $j->on("$sms.related_id", '=', "$mm.id")->where("$sms.related_type", (new MarketingMessage)->getMorphClass()))
                ->whereNotNull("$sms.order_id")->select(["$mm.channel", "$mm.broadcast_id", "$mm.automation_id", "$sms.order_id"])->distinct()->get());
        $amounts = $orderPairs->isEmpty() ? collect() : Order::query()->whereIn('id', $orderPairs->pluck('order_id')->unique())->pluck('amount', 'id');
        $orders = $orderPairs->groupBy(fn ($r) => $r->channel.'|'.$r->broadcast_id.'|'.$r->automation_id);

        $names = [
            'campaign' => Broadcast::query()->whereIn('id', $rows->pluck('broadcast_id')->filter()->unique())->pluck('name', 'id'),
            'automation' => Automation::query()->whereIn('id', $rows->pluck('automation_id')->filter()->unique())->get(['id', 'name', 'trigger'])->keyBy('id'),
        ];

        return $rows->map(function ($r) use ($texts, $orders, $amounts, $names) {
            $key = $r->channel.'|'.$r->broadcast_id.'|'.$r->automation_id;
            $email = $r->channel === 'email';
            $t = $texts[$key] ?? null;
            $paid = collect($orders[$key] ?? [])->pluck('order_id')->unique();
            $automation = $r->automation_id ? ($names['automation'][$r->automation_id] ?? null) : null;

            return [
                'kind' => $r->broadcast_id ? 'campaign' : 'automation',
                'id' => (int) ($r->broadcast_id ?: $r->automation_id),
                'name' => $r->broadcast_id ? ($names['campaign'][$r->broadcast_id] ?? 'Deleted campaign') : ($automation?->name ?? 'Deleted automation'),
                'detail' => $automation ? (Automation::TRIGGERS[$automation->trigger] ?? $automation->trigger) : null,
                'deleted' => $r->broadcast_id ? ! isset($names['campaign'][$r->broadcast_id]) : ! $automation,
                'channel' => $r->channel,
                'messages' => (int) $r->messages,
                'sent' => $email ? (int) $r->handed : (int) ($t->sent ?? 0),
                // E-mail: accepted by the sending service (bounces are not reported back).
                'delivered' => $email ? max(0, (int) $r->handed) : (int) ($t->delivered ?? 0),
                'failed' => $email ? (int) $r->failed_mm : (int) ($t->failed ?? 0) + (int) $r->failed_mm,
                'skipped' => (int) $r->skipped,
                'waiting' => (int) $r->waiting,
                'opened' => $email ? (int) $r->opened : 0,
                'seen' => $email ? 0 : (int) ($t->seen ?? 0),
                'clicked' => (int) $r->clicked,
                'unsubscribed' => (int) $r->unsubscribed,
                'orders' => $paid->count(),
                'revenue' => (float) $paid->sum(fn ($id) => (float) ($amounts[$id] ?? 0)),
            ];
        })->sortByDesc('sent')->values();
    }

    /** @return array<string, array<string, int|float>> totals per channel, plus "all" */
    public function totals(Collection $sources): array
    {
        $out = ['all' => self::blank()] + array_map(fn () => self::blank(), self::CHANNELS);
        foreach ($sources as $row) {
            foreach (array_keys(self::blank()) as $k) {
                $out[$row['channel']][$k] += $row[$k];
                $out['all'][$k] += $row[$k];
            }
        }

        return $out;
    }

    /**
     * Messages sent per day (or week / month for long periods), per channel, for the trend chart.
     *
     * @return array{unit: string, buckets: list<array{label: string, values: array<string, int>}>}
     */
    public function trend(?CarbonImmutable $from, ?CarbonImmutable $to, ?string $channel = null): array
    {
        $to ??= CarbonImmutable::now()->endOfDay();
        $from ??= ($first = MarketingMessage::query()->min('sent_at')) ? CarbonImmutable::parse($first)->startOfDay() : $to->subDays(29)->startOfDay();
        $days = (int) $from->diffInDays($to) + 1;
        $unit = $days > 370 ? 'month' : ($days > 62 ? 'week' : 'day');
        $keyOf = fn (CarbonImmutable $d) => match ($unit) {
            'month' => $d->format('Y-m'),
            'week' => $d->startOfWeek()->format('Y-m-d'),
            default => $d->format('Y-m-d'),
        };

        $buckets = [];
        for ($d = $from->startOfDay(); $d <= $to; $d = $d->add(1, $unit)) {
            $k = $keyOf($d);
            $buckets[$k] ??= ['label' => match ($unit) {
                'month' => $d->format('M y'), 'week' => $d->startOfWeek()->format('d M'), default => $d->format('d M'),
            }, 'values' => array_map(fn () => 0, self::CHANNELS)];
        }
        MarketingMessage::query()->whereNotNull('sent_at')->whereBetween('sent_at', [$from, $to])
            ->when($channel, fn ($q) => $q->where('channel', $channel))
            ->where(fn ($q) => $q->whereNotNull('broadcast_id')->orWhereNotNull('automation_id'))
            ->select(['channel', 'sent_at'])->orderBy('id')->lazy(2000)
            ->each(function ($m) use (&$buckets, $keyOf) {
                $k = $keyOf(CarbonImmutable::parse($m->sent_at));
                if (isset($buckets[$k]['values'][$m->channel])) {
                    $buckets[$k]['values'][$m->channel]++;
                }
            });

        return ['unit' => $unit, 'buckets' => array_values($buckets)];
    }

    /**
     * Unfinished checkouts in the period: reminded, won back (paid after a reminder or a click) and what they paid.
     * For SMS / WhatsApp only checkouts that got a text on that channel count; e-mail is not split out per checkout.
     *
     * @return array{started: int, reminded: int, recovered: int, revenue: float}
     */
    public function carts(?CarbonImmutable $from, ?CarbonImmutable $to, ?string $channel = null): array
    {
        $q = CheckoutCart::query()
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to))
            ->when(in_array($channel, ['sms', 'whatsapp'], true), fn ($q) => $q->whereIn('id', SmsMessage::query()
                ->where('related_type', (new CheckoutCart)->getMorphClass())->where('channel', $channel)->select('related_id')));
        $recovered = (clone $q)->where('status', 'converted')->where('recovered', true);

        return [
            'started' => (clone $q)->count(),
            'reminded' => (clone $q)->where('step', '>', 0)->count(),
            'recovered' => (clone $recovered)->count(),
            'revenue' => (float) Order::query()->whereIn('id', (clone $recovered)->whereNotNull('order_id')->select('order_id'))->sum('amount'),
        ];
    }

    public static function rate(int|float $part, int|float $of): ?float
    {
        return $of > 0 ? round($part * 100 / $of, 1) : null;
    }
}
