<?php

namespace App\Services;

use App\Mail\AdminNotification;
use App\Mail\OrderCompleted;
use App\Models\License;
use App\Models\MarketingMessage;
use App\Models\Order;
use App\Support\TrackEvents;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Runs once an order is paid: issue a license from the License Dashboard (when the plan needs one),
 * email the customer, notify the admin and fire the server-side Purchase event.
 */
class OrderFulfillment
{
    public function __construct(
        protected LicenseClient $licenses,
        protected Tracking $tracking,
        protected StoreApi $store,
        protected LicenseSync $sync,
    ) {}

    /** License Panel 2.0 Store API in use (the default), rather than the older shop integration. */
    public function usesStore(): bool
    {
        return setting('license.enabled') && $this->licenses->driver() === 'store';
    }

    /**
     * The order line the Store API expects for this order:
     *   package change → {change_plan: LIC-…, plan}   (a bigger package for the days that are left, no time added)
     *   renewal       → {renew: LIC-…, months}   (also a same-package re-purchase, routed as an extension)
     *   package change → {change_plan: LIC-…, plan}   (the end date stays; only for a tool with its own price table)
     *   trial upgrade → the new-license line plus {convert_trial: LIC-…}
     *   subscription  → {product, plan, months?, hosting?, trial?}
     *   device        → {product, license: lifetime | term:N | trial:MIN}
     */
    public static function storeItem(Order $order): array
    {
        $plan = $order->plan;
        $product = $order->product ?? $plan?->product;
        $item = ['line_id' => '1', 'qty' => 1, 'name' => mb_substr((string) $order->item_name, 0, 190)];

        if ($order->change_license_id) {
            return $item + ['change_plan' => $order->change_license_id, 'plan' => (string) $plan?->license_plan];
        }
        // 0 months: another package for the rest of the term, at the price the tool worked out.
        if ($order->renew_license_id && $order->extend_months === 0) {
            return $item + ['change_plan' => $order->renew_license_id, 'plan' => $plan?->license_plan];
        }
        if ($order->renew_license_id) {
            // Any number of months the plan buys (3, 6, 8, 12, 24…); the server adds it to the current end, or to today if it has ended.
            $months = (int) ($order->extend_months ?: $plan?->termMonths() ?: 12);

            return $item + ['renew' => $order->renew_license_id, 'months' => max(1, $months)];
        }
        // Trial → paid: the license server converts the trial (it shows as converted in its Trial Conversion report).
        if ($order->upgrade_license_id) {
            $item['convert_trial'] = $order->upgrade_license_id;
        }

        $code = (string) $product?->license_product_code;
        $legacy = (string) $plan?->license_plan_code;
        if ($plan?->license_plan || str_starts_with($legacy, 'plan:') || $product?->license_kind === 'subscription') {
            $planCode = $plan?->license_plan ?: (explode(':', $legacy)[1] ?? '');
            $months = $plan?->license_months ?: ((int) (explode(':', $legacy)[2] ?? 0) ?: null);

            return $item + array_filter([
                'product' => $code,
                'plan' => $planCode,
                'months' => $plan?->is_trial ? null : $months,
                'hosting' => $plan?->license_hosting,
                'trial' => $plan?->is_trial ? true : null,
                // Nothing is installed for an online tool, so its trial starts now.
                'start_now' => $plan?->is_trial && OnlineTools::is($code) ? true : null,
            ], fn ($v) => $v !== null && $v !== '');
        }

        return $item + ['product' => $code, 'license' => LicenseClient::specFor($plan)];
    }

    public function markPaid(Order $order, array $gatewayData = [], ?string $gatewayTxn = null): Order
    {
        if ($order->isPaid() && $order->status === 'completed') {
            return $order;
        }

        $alreadyPaid = $order->isPaid();
        if (in_array($order->status, ['cancelled', 'failed'], true)) {
            // Paid after all (e.g. after the unpaid-order timeout): it is no longer cancelled.
            $order->forceFill(['status' => 'pending', 'cancel_reason' => null, 'cancelled_at' => null]);
        }
        $order->forceFill([
            'payment_status' => 'paid',
            'paid_at' => $order->paid_at ?? now(),
            'gateway_txn_id' => $gatewayTxn ?: $order->gateway_txn_id,
            'payment_payload' => array_merge((array) $order->payment_payload, $gatewayData ? ['confirmation' => $gatewayData] : []),
        ])->save();

        $this->issueLicense($order);

        if (! $alreadyPaid) {
            app(OrderLifecycle::class)->supersede($order);
            try {
                app(Pricing::class)->grandfather($order);
            } catch (Throwable $e) {
                report($e);
            }
            app(SmsGateway::class)->creditPurchase($order);
            MarketingMessage::creditPurchase($order);
            $this->notify($order);
            $who = $this->who($order);
            $this->tracking->send('Purchase', $who, TrackEvents::order($order), 'purchase-'.$order->number, null, $order);
            foreach (TrackEvents::orderExtras($order) as $event => $id) {
                $this->tracking->send($event, $who, TrackEvents::order($order), $id, null, $order);
            }
        }

        return $order->refresh();
    }

    public function issueLicense(Order $order): void
    {
        $plan = $order->plan;
        // Download-only products (and service packages) are delivered by the e-mail itself: no license to issue.
        $product = $order->product ?? $plan?->product;
        if (! $plan || ! $plan->requires_license || ($product && ! $product->sellsLicense() && ! $order->renew_license_id) || $order->license_key || $order->license_ref) {
            $order->update(['status' => 'completed']);

            return;
        }

        if ($this->usesStore()) {
            $this->issueThroughStore($order);

            return;
        }

        if (! $this->licenses->enabled()) {
            $order->update(['status' => 'processing', 'license_error' => 'License dashboard connection is turned off. Issue the license manually or enable it in Settings.']);

            return;
        }

        try {
            $result = $this->licenses->issue($order);
            $order->update([
                // Renewals keep the customer's existing key; store the dashboard's reference instead.
                'license_key' => $result['key'] ?: ($order->license_key ?: null),
                'license_ref' => $result['ref'],
                'license_status' => $result['status'],
                // The GeckoX dashboard starts a term at the first activation, so no date is guessed for it.
                'license_expires_at' => $result['expires_at']
                    ?? ($this->licenses->driver() === 'generic' && $plan->durationDays() ? now()->addDays($plan->durationDays()) : null),
                'license_payload' => $result['raw'],
                'license_error' => null,
                'notes' => trim(($order->notes ? $order->notes."\n" : '').($result['message'] ?? '')) ?: null,
                'status' => 'completed',
            ]);
        } catch (Throwable $e) {
            Log::error('License issue failed for '.$order->number.': '.$e->getMessage());
            $order->update(['status' => 'processing', 'license_error' => $e->getMessage()]);
        }
    }

    protected function issueThroughStore(Order $order): void
    {
        $user = $order->user;
        if (! $user) {
            $order->update(['status' => 'processing', 'license_error' => 'This order has no customer account, so the license server cannot link the license. Attach the order to an account and retry.']);

            return;
        }
        if (! $this->store->configured()) {
            $order->update(['status' => 'processing', 'license_error' => 'Add the Store API key in System Settings → License server, then retry.']);

            return;
        }

        if ($order->change_license_id) {
            // Paid late, after another change: never make the package smaller than it is now.
            $now = License::where('license_id', $order->change_license_id)->first();
            $new = $order->plan?->license_plan;
            if ($now && $now->plan_code !== $new && ! PlanChange::holds((string) $now->product_code, $now->plan_code, $new)) {
                $order->update(['status' => 'processing', 'license_error' => 'The package of '.$now->license_id.' is now '.$now->plan_code.', which '.$new.' does not hold. Nothing was changed: refund this order or change the package in the License Panel.']);

                return;
            }
        }

        try {
            $result = $this->store->order($this->licenses->orderRef($order), $order->number, $user, [self::storeItem($order)]);
            $line = (array) ($result['items'][0] ?? []);
            $status = (string) ($line['status'] ?? 'error');
            if (! in_array($status, ['issued', 'renewed'], true)) {
                throw new StoreApiException($status === 'refused' ? 'REFUSED' : (string) ($line['code'] ?? 'ERROR'), (string) ($line['message'] ?? 'The license server did not deliver this line.'));
            }
            $lic = (array) ($line['license'] ?? []);
            $key = $line['key'] ?? null;
            if ($lic) {
                $this->sync->store($user, $lic, $key, $order);
                app(OnlineTools::class)->changed((string) ($lic['product'] ?? ''), $user);
            }
            $order->update([
                // Encrypted at rest; renewals keep the customer's existing key.
                'license_key' => $key ?: $order->license_key,
                'license_ref' => $lic['license_id'] ?? $order->license_ref,
                'license_status' => $lic['status'] ?? $status,
                'license_expires_at' => ! empty($lic['expires_at']) ? Carbon::createFromTimestamp((int) $lic['expires_at']) : null,
                'license_payload' => ['action' => $line['action'] ?? null, 'status' => $status, 'license' => $lic],
                'license_error' => null,
                'status' => 'completed',
            ]);
        } catch (Throwable $e) {
            Log::error('Store API delivery failed for '.$order->number.': '.$e->getMessage());
            $order->update(['status' => 'processing', 'license_error' => $e->getMessage()]);
        }
    }

    /** Retry deliveries that failed for a temporary reason (scheduled every 10 minutes). */
    public function retryPending(): int
    {
        $n = 0;
        Order::where('payment_status', 'paid')->where('status', 'processing')->whereNotNull('license_error')
            ->where('updated_at', '<', now()->subMinutes(max(1, (int) setting('license.retry_after_minutes', 5))))->where('paid_at', '>', now()->subDays(max(1, (int) setting('license.retry_for_days', 3))))
            ->limit(20)->get()->each(function (Order $order) use (&$n) {
                $this->issueLicense($order);
                $n += $order->refresh()->status === 'completed' ? 1 : 0;
            });

        return $n;
    }

    /**
     * Refund or cancel. A full refund (or a cancel) closes the order; a part refund keeps it paid and only records the money returned.
     * The License Dashboard suspends the license unless $suspend is false. The money itself is returned in EPS / bKash by hand.
     */
    public function reverse(Order $order, string $why = 'refunded', ?float $amount = null, ?string $reason = null, bool $suspend = true): void
    {
        $paid = (float) $order->amount;
        $amount = $amount === null ? $paid - (float) $order->refunded_amount : max(0, $amount);
        $total = min($paid, round((float) $order->refunded_amount + $amount, 2));
        $full = $why === 'cancelled' || $total >= $paid;

        $order->update(array_filter([
            'refunded_amount' => $why === 'refunded' ? $total : $order->refunded_amount,
            'refunded_at' => $why === 'refunded' ? now() : null,
            'refund_reason' => $reason ?: null,
        ], fn ($v) => $v !== null) + ($full ? ['payment_status' => $why === 'cancelled' ? 'cancelled' : 'refunded', 'status' => 'cancelled'] : []));
        if ($why === 'refunded' && $amount > 0) {
            $this->tracking->send('Refund', $this->who($order), TrackEvents::order($order, $amount), 'refund-'.$order->number.'-'.(int) round($total), null, $order);
        }

        if ($suspend && $order->change_license_id) {
            // Only the difference is given back; the licence itself was paid with another order and keeps running.
            $order->update(['notes' => trim($order->notes."\nThe licence ".$order->change_license_id.' was not suspended. Set its package back in the License Panel if it should be smaller again.')]);

            return;
        }
        if ($suspend && $this->licenses->enabled() && ($order->license_key || $order->license_ref)) {
            try {
                $this->usesStore()
                    ? $this->store->reverse($this->licenses->orderRef($order), $why)
                    : $this->licenses->reverse($order, $why);
                $order->update(['license_status' => 'suspended']);
            } catch (Throwable $e) {
                $order->update(['license_error' => 'Refund sync failed: '.$e->getMessage()]);
            }
        }
    }

    /** The buyer, for the server-side ad events (hashed by Tracking before it leaves). */
    protected function who(Order $order): array
    {
        return [
            'email' => $order->email, 'phone' => $order->phone, 'name' => $order->customer_name,
            'country' => $order->country, 'ip' => $order->ip, 'url' => url('/'), 'id' => $order->user_id,
        ] + (array) $order->tracking;
    }

    protected function notify(Order $order): void
    {
        try {
            Mail::to($order->email)->send(new OrderCompleted($order->refresh()));
            if (setting('mail.notify_orders') && ($admin = setting('mail.admin_email'))) {
                Mail::to($admin)->send(new AdminNotification('New paid order '.$order->number, [
                    'Order' => $order->number, 'Item' => $order->item_name, 'Amount' => $order->currency.' '.$order->amount,
                    'Customer' => $order->customer_name.' <'.$order->email.'>', 'Phone' => $order->phone,
                    'Method' => $order->payment_method, 'License' => $order->license_key ?: ($order->license_error ?: '—'),
                ] + $order->businessDetails(), $order->adminUrl()));
            }
        } catch (Throwable $e) {
            Log::warning('Order email failed: '.$e->getMessage());
        }
        // The SMS / WhatsApp confirmation is an automation ("After a purchase / payment", 0 days) with its template from
        // Outreach → Templates, so it can be written, switched off or sent on any channel like every other message.
    }
}
