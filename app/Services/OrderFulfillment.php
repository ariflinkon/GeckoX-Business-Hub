<?php

namespace App\Services;

use App\Mail\OrderCompleted;
use App\Mail\AdminNotification;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Runs once an order is paid: issue a license from the License Dashboard (when the plan needs one),
 * email the customer, notify the admin and fire the server-side Purchase event.
 */
class OrderFulfillment
{
    public function __construct(protected LicenseClient $licenses, protected Tracking $tracking) {}

    public function markPaid(Order $order, array $gatewayData = [], ?string $gatewayTxn = null): Order
    {
        if ($order->isPaid() && $order->status === 'completed') {
            return $order;
        }

        $alreadyPaid = $order->isPaid();
        $order->forceFill([
            'payment_status' => 'paid',
            'paid_at' => $order->paid_at ?? now(),
            'gateway_txn_id' => $gatewayTxn ?: $order->gateway_txn_id,
            'payment_payload' => array_merge((array) $order->payment_payload, $gatewayData ? ['confirmation' => $gatewayData] : []),
        ])->save();

        $this->issueLicense($order);

        if (! $alreadyPaid) {
            $this->notify($order);
            $this->tracking->send('Purchase', [
                'email' => $order->email, 'phone' => $order->phone, 'name' => $order->customer_name,
                'country' => $order->country, 'ip' => $order->ip, 'url' => url('/'),
            ], [
                'currency' => $order->currency, 'value' => (float) $order->amount,
                'content_ids' => [(string) $order->plan_id], 'content_name' => $order->item_name, 'content_type' => 'product',
            ], 'purchase-'.$order->number);
        }

        return $order->refresh();
    }

    public function issueLicense(Order $order): void
    {
        $plan = $order->plan;
        if (! $plan || ! $plan->requires_license || $order->license_key || $order->license_ref) {
            $order->update(['status' => 'completed']);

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

    /** Refund or cancel: mark the order and tell the License Dashboard so it suspends the license. */
    public function reverse(Order $order, string $why = 'refunded'): void
    {
        $order->update(['payment_status' => $why === 'cancelled' ? 'cancelled' : 'refunded', 'status' => 'cancelled']);
        if ($this->licenses->enabled() && ($order->license_key || $order->license_ref)) {
            try {
                $this->licenses->reverse($order, $why);
                $order->update(['license_status' => 'suspended']);
            } catch (Throwable $e) {
                $order->update(['license_error' => 'Refund sync failed: '.$e->getMessage()]);
            }
        }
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
                ], url('/admin/orders/'.$order->id.'/edit')));
            }
        } catch (Throwable $e) {
            Log::warning('Order email failed: '.$e->getMessage());
        }
    }
}
