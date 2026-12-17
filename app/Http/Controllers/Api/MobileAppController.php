<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppToken;
use App\Models\Broadcast;
use App\Models\CheckoutCart;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\SmsDevice;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\EpsGateway;
use App\Services\OrderFulfillment;
use App\Services\Reports;
use App\Services\SmsGateway;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * API for the GeckoX Android app's business side (docs/mobile-app-api.md): an admin connects the phone with a QR from
 * Outreach → Channel Settings → SMS → Connect a phone, then sees orders (product and service), customers, sales and campaign reports, approves pending
 * orders and creates new ones. Every call acts as that admin; the admin can disconnect the phone at any time.
 */
class MobileAppController extends Controller
{
    public const RANGES = ['today' => 'Today', '7d' => 'Last 7 days'] + Reports::RANGES + ['all' => 'All time'];

    /** POST /api/app/v1/pair — exchange the one-time code from the admin QR for a token. */
    public function pair(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20',
            'device_model' => 'nullable|string|max:80',
            'app_version' => 'nullable|string|max:20',
        ]);
        $row = AppToken::with('user')->where('pairing_code_hash', SmsDevice::hashToken(SmsDevice::normalizeCode($data['code'])))
            ->where('pairing_expires_at', '>', now())->first();
        if (! $row || ! $row->user?->isAdmin()) {
            return $this->error('BAD_CODE', 'This code is wrong or has expired. Show a new QR in the admin (Outreach → Channel Settings → SMS → Connect a phone).', 422);
        }
        $token = 'gxapp_'.Str::random(48);
        $row->forceFill([
            'token_hash' => SmsDevice::hashToken($token), 'pairing_code_hash' => null, 'pairing_expires_at' => null,
            'name' => $data['device_model'] ?? null, 'app_version' => $data['app_version'] ?? null,
            'last_used_at' => now(), 'last_ip' => $request->ip(),
        ])->save();
        Log::info('Mobile app connected for admin '.$row->user_id.' ('.($row->name ?: 'phone').')');

        return response()->json(['ok' => true, 'token' => $token] + $this->meOut($row));
    }

    /** GET /api/app/v1/me — site, admin and the numbers that need attention (polled for notifications). */
    public function me(Request $request)
    {
        return response()->json(['ok' => true] + $this->meOut($this->token($request)));
    }

    /** POST /api/app/v1/disconnect — the app forgets this site. */
    public function disconnect(Request $request)
    {
        $this->token($request)->delete();

        return response()->json(['ok' => true]);
    }

    /** GET /api/app/v1/summary?range= — sales, product vs service, customers, pipeline, recurring revenue. */
    public function summary(Request $request, Reports $reports)
    {
        [$range, $from, $to] = $this->period($request);
        $from ??= CarbonImmutable::create(2000);
        $orders = $reports->paidOrders($from, $to);
        $kinds = Order::query()->whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from, $to])
            ->selectRaw('kind, count(*) as n, sum(amount) as revenue, sum(refunded_amount) as refunds')->groupBy('kind')->get()->keyBy('kind');
        $kind = fn (string $k) => ['orders' => (int) ($kinds[$k]->n ?? 0), 'revenue' => (float) ($kinds[$k]->revenue ?? 0), 'refunds' => (float) ($kinds[$k]->refunds ?? 0)];
        $top = $orders->groupBy(fn (Order $o) => strtolower((string) $o->email))
            ->map(fn ($g) => ['name' => $g->first()->customer_name, 'email' => $g->first()->email, 'orders' => $g->count(), 'revenue' => (float) $g->sum('amount')])
            ->sortByDesc('revenue')->take(10)->values()->all();

        return response()->json([
            'ok' => true,
            'range' => $range, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'summary' => $reports->summary($from, $to),
            'products' => $kind('product'), 'services' => $kind('service'),
            'months' => $reports->months(),
            'series' => $this->series($from, $to),
            'by_product' => array_slice($reports->byProduct($orders), 0, 15),
            'by_source' => array_slice($reports->bySource($orders), 0, 10),
            'by_method' => $reports->byMethod($orders),
            'top_customers' => $top,
            'recurring' => $reports->recurring(),
            'pipeline' => $reports->pipeline($from, $to),
            'attention' => $this->attention(),
        ]);
    }

    /** GET /api/app/v1/orders?kind=product|service&status=&q=&page= — newest first, 25 a page. */
    public function orders(Request $request)
    {
        $q = Order::query()->with('plan:id,requires_license')->latest('id');
        $kind = $request->query('kind');
        if (in_array($kind, ['product', 'service'], true)) {
            $q->where('kind', $kind);
        }
        match ((string) $request->query('status')) {
            'attention' => $this->needsAttention($q),
            'pending' => $q->where('payment_status', 'pending'),
            'paid' => $q->where('payment_status', 'paid'),
            'failed' => $q->whereIn('payment_status', ['failed', 'cancelled']),
            'refunded' => $q->where(fn ($w) => $w->where('payment_status', 'refunded')->orWhere('refunded_amount', '>', 0)),
            default => null,
        };
        if (($s = trim((string) $request->query('q'))) !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn ($w) => $w->where('number', 'like', $like)->orWhere('customer_name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like)->orWhere('item_name', 'like', $like)->orWhere('manual_trx', 'like', $like));
        }
        if ($request->filled('user_id')) {
            $q->where('user_id', (int) $request->query('user_id'));
        }
        $page = $q->paginate(25);

        return response()->json([
            'ok' => true,
            'orders' => collect($page->items())->map(fn (Order $o) => $this->orderOut($o))->values(),
            'page' => $page->currentPage(), 'has_more' => $page->hasMorePages(), 'total' => $page->total(),
        ]);
    }

    /** GET /api/app/v1/orders/{number} */
    public function order(string $number)
    {
        return response()->json(['ok' => true, 'order' => $this->orderOut($this->find($number), true)]);
    }

    /** POST /api/app/v1/orders/{number}/approve — the money came in: mark paid, issue the license, e-mail the customer. */
    public function approve(Request $request, string $number, OrderFulfillment $fulfillment)
    {
        $order = $this->find($number);
        if ($order->isPaid() || $order->payment_status === 'refunded') {
            return $this->error('NOT_PENDING', 'This order is already '.$order->payment_status.'.', 409);
        }
        $order = $fulfillment->markPaid($order);
        Log::info('Order '.$order->number.' approved in the mobile app by admin '.$request->user()->id);

        return response()->json(['ok' => true, 'order' => $this->orderOut($order, true), 'warning' => $order->license_error ?: null]);
    }

    /** POST /api/app/v1/orders/{number}/reject — a pending order that will not be paid (wrong transaction id, duplicate…). */
    public function reject(Request $request, string $number)
    {
        $order = $this->find($number);
        $data = $request->validate(['reason' => 'nullable|string|max:250']);
        if ($order->isPaid() || $order->payment_status === 'refunded') {
            return $this->error('NOT_PENDING', 'This order is already '.$order->payment_status.'. Refund it in the admin.', 409);
        }
        $order->update(['payment_status' => 'cancelled', 'notes' => trim(($order->notes ? $order->notes."\n" : '')
            .'Rejected in the mobile app by '.$request->user()->name.(filled($data['reason'] ?? null) ? ': '.$data['reason'] : ''))]);

        return response()->json(['ok' => true, 'order' => $this->orderOut($order->refresh(), true)]);
    }

    /** GET /api/app/v1/catalog — products and service packages with their plans, for a new order. */
    public function catalog()
    {
        $products = Product::with(['plans' => fn ($q) => $q->orderBy('sort')])->orderBy('type')->orderBy('sort')->get()
            ->filter(fn (Product $p) => $p->plans->isNotEmpty())
            ->map(fn (Product $p) => [
                'id' => $p->id, 'name' => $p->tr('name', 'en'), 'name_bn' => $p->tr('name', 'bn'), 'active' => (bool) $p->is_active,
                'kind' => $p->type === 'package' ? 'service' : 'product',
                'plans' => $p->plans->map(fn (Plan $pl) => [
                    'id' => $pl->id, 'name' => $pl->tr('name', 'en'), 'name_bn' => $pl->tr('name', 'bn'), 'period' => $pl->billing_period,
                    'price' => (float) $pl->price_bdt, 'active' => (bool) $pl->is_active, 'license' => (bool) $pl->requires_license,
                ])->values(),
            ])->values();
        $methods = collect((array) setting('payment.manual_methods', []))->pluck('name')->filter()->values()->all();

        return response()->json(['ok' => true, 'products' => $products, 'methods' => array_values(array_unique(array_merge(['Cash'], $methods, ['bKash', 'Nagad', 'Bank'])))]);
    }

    /** POST /api/app/v1/orders — a new order typed in by the admin (phone sale, cash, bKash…), paid now or left pending. */
    public function createOrder(Request $request, OrderFulfillment $fulfillment)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer|exists:plans,id',
            'customer_name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'required|string|min:6|max:30',
            'company' => 'nullable|string|max:190',
            'domain' => 'nullable|string|max:190',
            'amount' => 'nullable|numeric|min:0|max:100000000',
            'paid' => 'required|boolean',
            'method' => 'nullable|string|max:60',
            'trx' => 'nullable|string|max:60',
            'sender' => 'nullable|string|max:30',
            'note' => 'nullable|string|max:1000',
        ]);
        $plan = Plan::with('product')->findOrFail($data['plan_id']);
        abort_unless($plan->product, 422, 'This plan has no product.');
        $price = (float) $plan->price_bdt;
        $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : $price;
        $admin = $request->user();

        // Licenses and the customer portal need an account: use the customer's own, or open one (they sign in with Google or reset the password).
        $email = strtolower(trim($data['email']));
        $user = User::where('email', $email)->first() ?? User::create([
            'name' => $data['customer_name'], 'email' => $email, 'phone' => $data['phone'], 'company' => $data['company'] ?? null,
            'password' => Str::random(40), 'role' => 'customer',
        ]);
        $user->fill(array_filter(['phone' => $user->phone ?: $data['phone'], 'company' => $user->company ?: ($data['company'] ?? null)]))->save();

        $order = Order::create([
            'number' => Order::generateNumber(),
            'user_id' => $user->id,
            'product_id' => $plan->product_id,
            'plan_id' => $plan->id,
            'item_name' => $plan->product->tr('name', 'en').' — '.$plan->tr('name', 'en').' ('.$plan->billing_period.')',
            'customer_name' => $data['customer_name'],
            'email' => $email,
            'phone' => $data['phone'],
            'company' => $data['company'] ?? null,
            'domain' => $data['domain'] ?? null,
            'country' => 'BD',
            'locale' => 'bn',
            'currency' => 'BDT',
            'subtotal' => $price,
            'discount' => max(0, $price - $amount),
            'balance_due' => 0,
            'amount' => $amount,
            'payment_method' => $amount <= 0 ? 'free' : 'manual',
            'manual_method' => $data['method'] ?? 'Cash',
            'manual_sender' => $data['sender'] ?? null,
            'manual_trx' => filled($data['trx'] ?? null) ? strtoupper(trim($data['trx'])) : null,
            'notes' => trim('Created in the mobile app by '.$admin->name.'. '.($data['note'] ?? '')),
            'ip' => $request->ip(),
        ]);
        if ($data['paid'] || $amount <= 0) {
            $order = $fulfillment->markPaid($order);
        }
        Log::info('Order '.$order->number.' created in the mobile app by admin '.$admin->id);

        return response()->json(['ok' => true, 'order' => $this->orderOut($order->refresh(), true), 'warning' => $order->license_error ?: null], 201);
    }

    /** GET /api/app/v1/customers?q=&page= — customer accounts with what they bought. */
    public function customers(Request $request)
    {
        $paid = fn ($q) => $q->whereIn('payment_status', ['paid', 'refunded']);
        $q = User::query()->where('role', 'customer')
            ->withCount(['orders as orders_count' => $paid])->withSum(['orders as revenue' => $paid], 'amount')->withMax('orders as last_order_at', 'created_at');
        if (($s = trim((string) $request->query('q'))) !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('company', 'like', $like));
        }
        $request->query('sort') === 'revenue' ? $q->orderByDesc('revenue') : $q->latest('id');
        $page = $q->paginate(25);

        return response()->json([
            'ok' => true,
            'customers' => collect($page->items())->map(fn (User $u) => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone, 'company' => $u->company,
                'orders' => (int) $u->orders_count, 'revenue' => (float) $u->revenue,
                'last_order_at' => $u->last_order_at ? CarbonImmutable::parse($u->last_order_at)->timestamp : null, 'joined_at' => $u->created_at?->timestamp,
            ])->values(),
            'page' => $page->currentPage(), 'has_more' => $page->hasMorePages(), 'total' => $page->total(),
        ]);
    }

    /**
     * GET /api/app/v1/campaigns?channel=whatsapp|sms|email&range= — the channel's numbers (as in Outreach → Reports)
     * and each campaign with its own numbers.
     */
    public function campaigns(Request $request)
    {
        $channel = in_array($request->query('channel'), ['whatsapp', 'sms', 'email'], true) ? $request->query('channel') : 'whatsapp';
        [$range, $from, $to] = $this->period($request);
        $within = fn (Builder $q, string $col) => $q->when($from, fn ($q) => $q->where($col, '>=', $from))->where($col, '<=', $to);

        if ($channel === 'email') {
            $row = $within(MarketingMessage::query()->where('channel', 'email'), 'created_at')
                ->selectRaw("count(*) as total, sum(sent_at is not null) as sent, sum(opened_at is not null) as opened, sum(clicked_at is not null) as clicked,
                    sum(unsubscribed_at is not null) as unsubscribed, sum(status = 'failed') as failed, sum(status = 'queued') as waiting,
                    count(distinct order_id) as bought")->first();
            $totals = array_map('intval', $row?->only(['total', 'sent', 'opened', 'clicked', 'unsubscribed', 'failed', 'waiting', 'bought']) ?? []);
        } else {
            $base = $within(SmsMessage::query()->where('channel', $channel), 'created_at');
            $row = (clone $base)->selectRaw("count(*) as total, sum(sent_at is not null) as sent, sum(delivered_at is not null) as delivered,
                sum(read_at is not null) as seen, sum(status = 'failed') as failed, sum(status in ('queued','sending')) as waiting,
                count(distinct order_id) as bought")->first();
            $totals = array_map('intval', $row?->only(['total', 'sent', 'delivered', 'seen', 'failed', 'waiting', 'bought']) ?? []);
            $totals['clicked'] = (clone $base)->whereHasMorph('related', [MarketingMessage::class, CheckoutCart::class], fn ($m) => $m->whereNotNull('clicked_at'))->count();
        }

        $campaigns = Broadcast::query()->where('channel', $channel)
            ->where(fn ($w) => $within($w, 'created_at')->orWhere(fn ($w) => $within($w, 'started_at')))
            ->latest('id')->limit(50)->get()
            ->map(function (Broadcast $b) {
                $s = $b->stats();
                $bought = $b->messages()->whereNotNull('order_id')->distinct()->count('order_id');

                return ['id' => $b->id, 'name' => $b->name, 'status' => $b->status, 'recipients' => (int) $b->recipients,
                    'started_at' => ($b->started_at ?? $b->scheduled_at)?->timestamp, 'bought' => $bought] + $s;
            })->values();

        return response()->json(['ok' => true, 'channel' => $channel, 'range' => $range, 'from' => $from?->toDateString(), 'to' => $to->toDateString(),
            'totals' => $totals, 'campaigns' => $campaigns]);
    }

    /** POST /api/app/v1/orders/{number}/send-link {channel: sms|whatsapp} — text the payment link to the customer through the site's own senders. */
    public function sendLink(Request $request, string $number, SmsGateway $sms)
    {
        $order = $this->find($number);
        $channel = $request->validate(['channel' => 'required|in:sms,whatsapp'])['channel'];
        if (! $order->canBePaidOnline()) {
            return $this->error('NOT_PENDING', 'This order does not need a payment.', 409);
        }
        if (! $sms->enabled($channel)) {
            return $this->error('CHANNEL_OFF', ($channel === 'sms' ? 'SMS' : 'WhatsApp').' sending is switched off in Outreach → Channel Settings.', 422);
        }
        $site = t(setting('general.site_name'), 'bn') ?: config('app.name');
        $text = $site.': '.$order->customer_name.', আপনার অর্ডার '.$order->number.' ('.mb_substr((string) $order->item_name, 0, 60).') — '
            .money($order->amount).'। পেমেন্ট করুন: '.$order->payUrl();
        $msg = $sms->queue((string) $order->phone, $text, 'transactional', ['channel' => $channel, 'related' => $order, 'user' => $order->user]);
        if (! $msg) {
            return $this->error('NOT_QUEUED', 'The customer\'s phone number is not valid.', 422);
        }

        return response()->json(['ok' => true, 'queued' => true, 'pay_url' => $order->payUrl()]);
    }

    /** GET /api/app/v1/sms-devices — the site's SMS phones/SIMs with today's use. */
    public function smsDevices()
    {
        return response()->json(['ok' => true, 'devices' => SmsDevice::where('channel', 'sms')->orderBy('id')->get()->map(fn (SmsDevice $d) => [
            'id' => $d->id, 'name' => $d->name, 'phone' => $d->phone_number, 'operator' => $d->operator, 'sim_slot' => $d->sim_slot,
            'paired' => $d->isPaired(), 'online' => $d->isOnline(), 'active' => (bool) $d->is_active,
            'per_day' => (int) $d->per_day, 'per_minute' => (int) $d->per_minute, 'sent_today' => $d->sentSince(now()->startOfDay()),
        ])->values()]);
    }

    /**
     * POST /api/app/v1/sms-devices — add a SIM of this phone as a new SMS sender, any time (no QR). Each SIM has its own
     * limits; when one reaches its daily limit the others keep sending the queue.
     */
    public function addSmsDevice(Request $request)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:80',
            'phone_number' => 'nullable|string|max:30',
            'operator' => 'nullable|string|max:40',
            'sim_slot' => 'nullable|integer|min:0|max:3',
            'device_model' => 'nullable|string|max:80',
            'app_version' => 'nullable|string|max:20',
            'per_day' => 'nullable|integer|min:1|max:100000',
            'per_minute' => 'nullable|integer|min:1|max:600',
        ]);
        $token = 'gxsms_'.Str::random(48);
        $slot = (int) ($data['sim_slot'] ?? 0);
        $device = SmsDevice::create([
            'name' => ($data['name'] ?? null) ?: trim(($data['device_model'] ?? 'Phone').' · SIM '.($slot + 1).($data['operator'] ?? null ? ' '.$data['operator'] : '')),
            'channel' => 'sms',
            'phone_number' => $data['phone_number'] ?? null, 'operator' => $data['operator'] ?? null, 'sim_slot' => $slot,
            'device_model' => $data['device_model'] ?? null, 'app_version' => $data['app_version'] ?? null,
            'per_minute' => $data['per_minute'] ?? (int) setting('sms.default_per_minute', 6),
            'per_day' => $data['per_day'] ?? (int) setting('sms.default_per_day', 200),
            'allow_marketing' => true, 'is_active' => true,
        ]);
        $device->forceFill(['token_hash' => SmsDevice::hashToken($token), 'last_seen_at' => now(), 'last_ip' => $request->ip()])->save();
        Log::info('SMS sender '.$device->id.' added from the mobile app by admin '.$request->user()->id);

        return response()->json(['ok' => true, 'token' => $token,
            'device' => ['id' => $device->id, 'name' => $device->name, 'channel' => 'sms', 'per_minute' => $device->per_minute, 'per_day' => $device->per_day, 'allow_marketing' => true],
            'config' => ['enabled' => app(SmsGateway::class)->enabled('sms'), 'poll_seconds' => (int) setting('sms.poll_seconds', 20),
                'heartbeat_seconds' => (int) setting('sms.heartbeat_seconds', 300), 'send_gap_ms' => (int) setting('sms.send_gap_ms', 3000), 'sent_today' => 0],
            'site' => ['name' => t(setting('general.site_name'), 'en') ?: (string) config('app.name'), 'url' => url('/')]], 201);
    }

    /** POST /api/app/v1/sms-devices/{id}/unpair — stop a SIM sending (it stays in the admin list, unpaired). */
    public function unpairSmsDevice(int $id)
    {
        $d = SmsDevice::where('channel', 'sms')->findOrFail($id);
        $d->forceFill(['token_hash' => null])->save();

        return response()->json(['ok' => true]);
    }

    // ------------------------------------------------------------------ helpers

    protected function token(Request $request): AppToken
    {
        return $request->attributes->get('app_token');
    }

    protected function find(string $number): Order
    {
        return Order::with(['plan', 'product'])->where('number', $number)->firstOrFail();
    }

    /** @return array{0:string,1:?CarbonImmutable,2:CarbonImmutable} */
    protected function period(Request $request): array
    {
        $now = CarbonImmutable::now();
        $date = fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? CarbonImmutable::parse($d) : null;
        if ($request->query('range') === 'custom' && ($a = $date($request->query('from'))) && ($b = $date($request->query('to')))) {
            [$a, $b] = $a->gt($b) ? [$b, $a] : [$a, $b];

            return ['custom', $a->startOfDay(), $b->endOfDay()];
        }
        $range = array_key_exists((string) $request->query('range'), self::RANGES) ? (string) $request->query('range') : 'this_month';
        [$from, $to] = match ($range) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'all' => [null, $now->endOfDay()],
            default => Reports::period($range),
        };

        return [$range, $from, $to];
    }

    /**
     * Revenue and paid orders over the period, for the growth chart: one point a day up to 92 days, else one a month.
     *
     * @return list<array{label:string, date:string, revenue:float, orders:int}>
     */
    protected function series(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $from = $from->max($to->subYears(3)->startOfMonth());
        $daily = $from->diffInDays($to) <= 92;
        $key = fn ($d) => $daily ? $d->format('Y-m-d') : $d->format('Y-m');
        $rows = Order::query()->whereIn('payment_status', ['paid', 'refunded'])->whereBetween('paid_at', [$from, $to])->get(['amount', 'refunded_amount', 'paid_at']);
        $sum = $rows->groupBy(fn ($o) => $key($o->paid_at))->map(fn ($g) => ['revenue' => (float) $g->sum('amount') - (float) $g->sum('refunded_amount'), 'orders' => $g->count()]);
        $out = [];
        for ($d = $daily ? $from->startOfDay() : $from->startOfMonth(); $d->lte($to); $d = $daily ? $d->addDay() : $d->addMonthNoOverflow()) {
            $k = $key($d);
            $out[] = ['label' => $daily ? $d->format('j M') : $d->format('M y'), 'date' => $k, 'revenue' => round($sum[$k]['revenue'] ?? 0, 2), 'orders' => $sum[$k]['orders'] ?? 0];
        }

        return $out;
    }

    /** Orders the admin has to act on: manual payments waiting for approval, paid orders whose license did not go out. */
    protected function needsAttention(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where(fn ($w) => $w->where('payment_method', 'manual')->where('payment_status', 'pending'))
            ->orWhere(fn ($w) => $w->where('payment_status', 'paid')->where('status', 'processing')));
    }

    protected function attention(): array
    {
        $rows = $this->needsAttention(Order::query())->selectRaw('kind, count(*) as n, max(id) as last_id')->groupBy('kind')->get()->keyBy('kind');

        return ['product' => (int) ($rows['product']->n ?? 0), 'service' => (int) ($rows['service']->n ?? 0),
            'last_id' => (int) $rows->max('last_id'), 'today_orders' => Order::where('created_at', '>=', now()->startOfDay())->count()];
    }

    protected function meOut(AppToken $t): array
    {
        $logo = setting('general.logo');

        return [
            'site' => ['name' => t(setting('general.site_name'), 'en') ?: (string) config('app.name'), 'url' => url('/'), 'admin_url' => admin_url(),
                'logo' => $logo ? (str_starts_with($logo, 'http') ? $logo : asset(ltrim($logo, '/'))) : null, 'currency' => 'BDT'],
            'user' => ['id' => $t->user->id, 'name' => $t->user->name, 'email' => $t->user->email],
            'attention' => $this->attention(),
            'ranges' => self::RANGES,
        ];
    }

    protected function orderOut(Order $o, bool $full = false): array
    {
        $out = [
            'number' => $o->number, 'kind' => $o->kind ?: 'product', 'item' => $o->item_name,
            'customer' => $o->customer_name, 'email' => $o->email, 'phone' => $o->phone, 'company' => $o->company,
            'amount' => (float) $o->amount, 'currency' => $o->currency ?: 'BDT', 'refunded' => (float) $o->refunded_amount,
            'payment_status' => $o->payment_status, 'status' => $o->status,
            'method' => $o->payment_method === 'manual' ? ($o->manual_method ?: 'manual') : strtoupper((string) $o->payment_method),
            'trx' => $o->manual_trx, 'sender' => $o->manual_sender,
            'needs_approval' => $o->payment_method === 'manual' && $o->payment_status === 'pending',
            'created_at' => $o->created_at?->timestamp, 'paid_at' => $o->paid_at?->timestamp,
        ];
        if (! $full) {
            return $out;
        }

        return $out + [
            'domain' => $o->domain, 'country' => $o->country, 'subtotal' => (float) $o->subtotal, 'discount' => (float) $o->discount,
            'coupon' => $o->coupon_code, 'balance_due' => (float) $o->balance_due, 'is_deposit' => (bool) $o->is_deposit, 'is_renewal' => (bool) $o->is_renewal,
            'license_key' => $o->license_key, 'license_status' => $o->license_status, 'license_expires_at' => $o->license_expires_at?->timestamp,
            'license_error' => $o->license_error, 'notes' => $o->notes, 'extra' => (array) $o->extra,
            'refunded_at' => $o->refunded_at?->timestamp, 'refund_reason' => $o->refund_reason,
            'utm' => array_filter((array) $o->utm, fn ($v) => is_scalar($v)),
            'admin_url' => $o->adminUrl(), 'status_url' => $o->statusUrl(),
            'pay_url' => $o->canBePaidOnline() ? $o->payUrl() : null,
            'online_payment' => app(EpsGateway::class)->enabled(),
            'can_approve' => ! $o->isPaid() && $o->payment_status !== 'refunded',
        ];
    }

    protected function error(string $code, string $message, int $status)
    {
        return response()->json(['ok' => false, 'error' => ['code' => $code, 'message' => $message]], $status);
    }
}
