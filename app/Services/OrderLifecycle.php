<?php

namespace App\Services;

use App\Models\CheckoutCart;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Unpaid orders, the WooCommerce way:
 *  - a customer can always start a new order, even with an unpaid one for the same plan;
 *  - the new order (and paying any order) cancels their older unpaid orders for that plan ("superseded");
 *  - closing, cancelling or failing at the payment gateway marks the order cancelled / failed straight away;
 *  - online orders left unpaid longer than Admin → Payments → "Cancel unpaid orders after" are cancelled by
 *    `orders:cancel-expired-pending` (scheduled every five minutes), after one last check with EPS.
 * Manual bKash / Nagad orders with a transaction ID wait for the admin and are never cancelled here, nor are
 * quotation payments. A cancelled order can still be paid from a payment link the admin sent (it reopens).
 */
class OrderLifecycle
{
    public const REASONS = [
        'superseded' => 'Replaced by a newer order',
        'gateway_cancel' => 'Customer left the payment page',
        'gateway_fail' => 'Payment failed',
        'unpaid_timeout' => 'Not paid in time',
    ];

    /** Older unpaid orders of the same customer for the same plan, closed in favour of $order. */
    public function supersede(Order $order): int
    {
        if (! $order->plan_id || $order->quote_id || (! $order->user_id && ! $order->email)) {
            return 0;
        }
        $n = 0;
        $this->unpaid(Order::query())
            ->where('plan_id', $order->plan_id)
            ->whereKeyNot($order->id)
            ->where('created_at', '<=', $order->created_at ?? now())
            ->where(fn ($q) => $q->when($order->user_id, fn ($q) => $q->where('user_id', $order->user_id))
                ->when($order->email, fn ($q) => $q->orWhere('email', $order->email)))
            ->get()
            ->each(function (Order $old) use ($order, &$n) {
                $this->cancel($old, 'superseded', 'cancelled', 'Replaced by order '.$order->number.'.');
                $n++;
            });

        return $n;
    }

    /** The customer closed, cancelled or failed at the gateway: say so on the order at once. */
    public function gatewayClosed(Order $order, string $how): void
    {
        if ($order->isPaid()) {
            return;
        }
        $how === 'cancel'
            ? $this->cancel($order, 'gateway_cancel', 'cancelled')
            : $this->cancel($order, 'gateway_fail', 'failed');
    }

    public function cancel(Order $order, string $reason, string $paymentStatus = 'cancelled', ?string $note = null): void
    {
        if ($order->isPaid()) {
            return;
        }
        $order->forceFill([
            'payment_status' => $paymentStatus,
            'status' => $paymentStatus === 'failed' ? 'failed' : 'cancelled',
            'cancel_reason' => $reason,
            'cancelled_at' => now(),
            'notes' => $note ? trim(($order->notes ? $order->notes."\n" : '').$note) : $order->notes,
        ])->save();

        // The checkout this order came from can be followed up again (cart recovery), unless they ordered again.
        if ($reason !== 'superseded') {
            CheckoutCart::where('order_id', $order->id)->where('status', 'converted')
                ->get()->each(fn (CheckoutCart $c) => $c->forceFill(['status' => 'open', 'order_id' => null, 'converted_at' => null, 'last_activity_at' => now()])->save());
        }
    }

    /** Minutes an online order may stay unpaid; 0 = never cancel. */
    public function timeout(): int
    {
        return max(0, (int) setting('payment.unpaid_timeout_minutes', 60));
    }

    /** @return array{cancelled: int, paid: int} */
    public function expire(?EpsGateway $eps = null, ?OrderFulfillment $fulfillment = null, int $limit = 100): array
    {
        $r = ['cancelled' => 0, 'paid' => 0];
        if (! ($minutes = $this->timeout())) {
            return $r;
        }
        $eps ??= app(EpsGateway::class);
        $fulfillment ??= app(OrderFulfillment::class);

        $this->unpaid(Order::query())->where('payment_status', 'pending')->where('payment_method', 'eps')
            // Timed from the last payment attempt, so an old order reopened from a payment link gets the full time again.
            ->where('updated_at', '<', now()->subMinutes($minutes))
            ->orderBy('id')->limit($limit)->get()
            ->each(function (Order $order) use ($eps, $fulfillment, &$r) {
                // The customer may have paid without coming back to the site: ask EPS once before cancelling.
                if ($order->merchant_txn_id && $eps->enabled()) {
                    try {
                        $verify = $eps->verify($order->merchant_txn_id);
                        if ($eps->isSuccessful($verify, $order)) {
                            $fulfillment->markPaid($order, $verify, (string) ($verify['EpsTransactionId'] ?? $verify['epsTransactionId'] ?? ''));
                            $r['paid']++;

                            return;
                        }
                    } catch (Throwable $e) {
                        Log::info('EPS check before cancelling '.$order->number.' failed: '.$e->getMessage());
                    }
                }
                $this->cancel($order, 'unpaid_timeout');
                $r['cancelled']++;
            });

        return $r;
    }

    /** Orders that are not paid and may be closed automatically. */
    protected function unpaid(Builder $q): Builder
    {
        return $q->whereIn('payment_status', ['pending', 'failed'])
            ->whereNull('quote_id')
            ->where(fn ($q) => $q->where('payment_method', '!=', 'manual')->orWhereNull('manual_trx')->orWhere('manual_trx', ''));
    }
}
