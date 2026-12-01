<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\EpsGateway;
use App\Services\Quotes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class QuoteController extends Controller
{
    protected function find(string $token): Quote
    {
        $quote = Quote::where('token', $token)->firstOrFail();
        // The customer reads it in the language it was written in.
        app()->setLocale($quote->locale === 'en' ? 'en' : 'bn');
        if ($quote->isExpired() && $quote->status !== 'expired') {
            $quote->update(['status' => 'expired']);
        }

        return $quote;
    }

    protected function methods(EpsGateway $eps): array
    {
        return array_values(array_filter([
            $eps->enabled() ? 'eps' : null,
            setting('payment.manual_enabled') && ! empty(setting('payment.manual_methods')) ? 'manual' : null,
        ]));
    }

    public function show(Request $request, string $token, Quotes $quotes, EpsGateway $eps)
    {
        $quote = $this->find($token);
        abort_if($quote->status === 'draft' && ! $request->user()?->isStaff(), 404);
        if (! $request->user()?->isStaff()) {
            $quotes->viewed($quote);
        }

        return response()->view('site.quote', [
            'quote' => $quote,
            'methods' => $this->methods($eps),
            'receipts' => $quote->orders()->where('payment_status', 'paid')->oldest('paid_at')->get(),
        ])->header('X-Robots-Tag', 'noindex');
    }

    public function accept(string $token, Quotes $quotes)
    {
        $quote = $this->find($token);
        if ($quote->isOpen()) {
            $quotes->accept($quote);
        }

        return redirect()->to($quote->url().'#pay');
    }

    public function decline(Request $request, string $token, Quotes $quotes)
    {
        $quote = $this->find($token);
        $data = $request->validate(['reason' => 'nullable|string|max:500']);
        if ($quote->isOpen()) {
            $quotes->decline($quote, $data['reason'] ?? null);
        }

        return redirect()->to($quote->url());
    }

    public function pay(Request $request, string $token, Quotes $quotes, EpsGateway $eps, CheckoutController $checkout)
    {
        $quote = $this->find($token);
        abort_unless($quote->status === 'accepted' && $quote->nextPayment() > 0, 422);
        $methods = $this->methods($eps);
        abort_if(empty($methods), 422, __('site.checkout.unavailable'));
        $data = $request->validate([
            'payment_method' => 'required|in:'.implode(',', $methods),
            'manual_method' => 'required_if:payment_method,manual|nullable|string|max:60',
            'manual_sender' => 'required_if:payment_method,manual|nullable|string|max:30',
            'manual_trx' => 'required_if:payment_method,manual|nullable|string|max:60',
        ]);

        $order = $quotes->order($quote, $data['payment_method'], $data);
        if ($order->payment_method === 'manual') {
            $checkout->notifyManual($order);

            return redirect()->to($order->statusUrl());
        }

        try {
            return redirect()->away($eps->initialize($order));
        } catch (Throwable $e) {
            Log::error('EPS init failed for '.$order->number.': '.$e->getMessage());
            $order->update(['payment_status' => 'failed', 'notes' => 'EPS init: '.$e->getMessage()]);

            return back()->withErrors(['payment_method' => __('site.errors.payment')]);
        }
    }
}
