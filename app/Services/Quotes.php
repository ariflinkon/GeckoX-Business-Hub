<?php

namespace App\Services;

use App\Mail\AdminNotification;
use App\Mail\QuoteMail;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Quotation life cycle: send → opened → accepted / declined → paid (advance, then the rest). Keeps the lead in step. */
class Quotes
{
    public function send(Quote $quote): void
    {
        Mail::to($quote->email)->send(new QuoteMail($quote));
        $quote->update(['status' => in_array($quote->status, ['draft', 'expired'], true) ? 'sent' : $quote->status, 'sent_at' => now()]);
        $this->onLead($quote, 'Quotation '.$quote->number.' sent ('.money($quote->total).')', fn (Lead $l) => in_array($l->status, ['new', 'contacted', 'qualified'], true) ? ['status' => 'proposal'] : []);
    }

    public function viewed(Quote $quote): void
    {
        if ($quote->status === 'sent') {
            $quote->update(['status' => 'viewed', 'viewed_at' => now()]);
            $this->onLead($quote, 'Customer opened quotation '.$quote->number);
        }
    }

    public function accept(Quote $quote): void
    {
        $quote->update(['status' => 'accepted', 'accepted_at' => now()]);
        $this->onLead($quote, 'Customer accepted quotation '.$quote->number.' ('.money($quote->total).')', fn () => ['status' => 'won', 'value' => $quote->total]);
        $this->tellAdmin($quote, 'Quotation accepted: '.$quote->number);
    }

    public function decline(Quote $quote, ?string $reason): void
    {
        $quote->update(['status' => 'declined', 'declined_at' => now(), 'decline_reason' => $reason ?: null]);
        $this->onLead($quote, 'Customer declined quotation '.$quote->number.($reason ? ': '.$reason : ''));
        $this->tellAdmin($quote, 'Quotation declined: '.$quote->number, ['Reason' => $reason ?: '—']);
    }

    /** A new unpaid order for the next payment on this quotation (advance first, then the rest). */
    public function order(Quote $quote, string $method, array $manual = []): Order
    {
        $amount = $quote->nextPayment();
        $first = $quote->paid() <= 0;
        $deposit = $first && $quote->deposit_percent && $quote->deposit_percent < 100;
        $label = $deposit ? ' — advance '.$quote->deposit_percent.'%' : ($first ? '' : ' — balance');
        $user = $quote->user ?? ($quote->email ? User::where('email', strtolower($quote->email))->first() : null);

        return Order::create([
            'number' => Order::generateNumber(),
            'user_id' => $user?->id,
            'quote_id' => $quote->id,
            'item_name' => mb_substr($quote->title, 0, 200).' ('.$quote->number.')'.$label,
            'customer_name' => $quote->customer_name,
            'email' => strtolower((string) $quote->email),
            'phone' => $quote->phone,
            'company' => $quote->company,
            'country' => 'BD',
            'locale' => $quote->locale,
            'currency' => $quote->currency,
            'subtotal' => $amount,
            'discount' => 0,
            'is_deposit' => $deposit,
            'balance_due' => max(0, round((float) $quote->total - $quote->paid() - $amount, 2)),
            'amount' => $amount,
            'payment_method' => $method,
            'manual_method' => $manual['manual_method'] ?? null,
            'manual_sender' => $manual['manual_sender'] ?? null,
            'manual_trx' => isset($manual['manual_trx']) ? strtoupper(trim($manual['manual_trx'])) : null,
            'ip' => request()->ip(),
        ]);
    }

    protected function onLead(Quote $quote, string $note, ?callable $changes = null): void
    {
        if (! $lead = $quote->lead) {
            return;
        }
        $lead->activities()->create(['type' => 'quote', 'body' => $note, 'user_id' => auth()->id(), 'created_at' => now()]);
        if ($changes && ($c = $changes($lead))) {
            $lead->update($c);
        }
    }

    protected function tellAdmin(Quote $quote, string $subject, array $extra = []): void
    {
        if (! ($to = setting('mail.admin_email'))) {
            return;
        }
        try {
            Mail::to($to)->send(new AdminNotification($subject, [
                'Quotation' => $quote->number.' — '.$quote->title, 'Total' => money($quote->total),
                'Customer' => $quote->customer_name.' <'.$quote->email.'> '.$quote->phone,
            ] + $extra, admin_url('quotes/'.$quote->id.'/edit')));
        } catch (Throwable $e) {
            Log::warning('Quote admin e-mail failed: '.$e->getMessage());
        }
    }
}
