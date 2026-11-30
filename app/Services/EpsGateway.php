<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * EPS (Easy Payment System, Bangladesh) hosted checkout.
 *
 * Flow: GetToken → InitializeEPS (returns RedirectURL) → customer pays on EPS →
 * EPS redirects to our success/fail/cancel URL → we confirm with
 * CheckMerchantTransactionStatus before marking the order paid.
 *
 * Every request carries an `x-hash` header: base64(HMAC-SHA512(value, hashKey)), where value is
 * the username for GetToken and the merchantTransactionId for the payment calls.
 * Credentials and base URLs are set in Admin → Settings → Payments.
 */
class EpsGateway
{
    public function enabled(): bool
    {
        return (bool) setting('payment.eps_enabled') && setting('payment.eps_merchant_id') && setting('payment.eps_hash_key');
    }

    protected function baseUrl(): string
    {
        return rtrim((string) (setting('payment.eps_sandbox', true) ? setting('payment.eps_sandbox_url') : setting('payment.eps_live_url')), '/');
    }

    public function hash(string $value): string
    {
        return base64_encode(hash_hmac('sha512', $value, (string) setting('payment.eps_hash_key'), true));
    }

    public function token(): string
    {
        $cacheKey = 'eps.token.'.md5($this->baseUrl().setting('payment.eps_username'));

        return Cache::remember($cacheKey, now()->addMinutes(20), function () {
            $username = (string) setting('payment.eps_username');
            $response = Http::timeout(30)->acceptJson()
                ->withHeaders(['x-hash' => $this->hash($username)])
                ->post($this->baseUrl().'/v1/Auth/GetToken', [
                    'userName' => $username,
                    'password' => (string) setting('payment.eps_password'),
                ]);

            $token = $response->json('token') ?? $response->json('Token');
            if (! $token) {
                throw new RuntimeException('EPS token request failed: '.($response->json('errorMessage') ?? $response->json('ErrorMessage') ?? $response->body()));
            }

            return $token;
        });
    }

    /** Starts a payment and returns the EPS page URL to send the customer to. */
    public function initialize(Order $order): string
    {
        // EPS wants a new, unique, numeric (10+ digit) merchantTransactionId and CustomerOrderId on every attempt,
        // so a customer who retries after a failed payment gets fresh ids. Earlier ids stay in payment_payload.
        $attempt = (int) (($order->payment_payload['attempts'] ?? 0)) + 1;
        do {
            $txn = now()->format('ymdHis').random_int(1000, 9999);
        } while (Order::where('merchant_txn_id', $txn)->exists());
        $previous = array_values(array_filter(array_merge((array) ($order->payment_payload['previous_txn_ids'] ?? []), [$order->merchant_txn_id])));
        $order->merchant_txn_id = $txn;
        $order->payment_payload = array_merge((array) $order->payment_payload, ['attempts' => $attempt, 'previous_txn_ids' => $previous]);
        $order->save();

        $payload = [
            'merchantId' => (string) setting('payment.eps_merchant_id'),
            'storeId' => (string) setting('payment.eps_store_id'),
            'CustomerOrderId' => $attempt > 1 ? $order->number.'-'.$attempt : $order->number,
            'merchantTransactionId' => $order->merchant_txn_id,
            'transactionTypeId' => 1,
            'financialEntityId' => 0,
            'transitionStatusId' => 0,
            'totalAmount' => (float) $order->amount,
            'ipAddress' => (string) ($order->ip ?: '0.0.0.0'),
            'version' => '1',
            'successUrl' => route('payment.eps.callback', ['status' => 'success']),
            'failUrl' => route('payment.eps.callback', ['status' => 'fail']),
            'cancelUrl' => route('payment.eps.callback', ['status' => 'cancel']),
            'customerName' => $order->customer_name,
            'customerEmail' => $order->email,
            'CustomerAddress' => $order->company ?: 'N/A',
            'CustomerAddress2' => '',
            'CustomerCity' => 'Dhaka',
            'CustomerState' => 'Dhaka',
            'CustomerPostcode' => '1000',
            'CustomerCountry' => $order->country ?: 'BD',
            'CustomerPhone' => $order->phone ?: '',
            'ShipmentName' => '', 'ShipmentAddress' => '', 'ShipmentAddress2' => '', 'ShipmentCity' => '',
            'ShipmentState' => '', 'ShipmentPostcode' => '', 'ShipmentCountry' => '',
            'ValueA' => $order->number, 'ValueB' => '', 'ValueC' => '', 'ValueD' => '',
            'ShippingMethod' => 'NO',
            'NoOfItem' => '1',
            'ProductName' => mb_substr($order->item_name, 0, 100),
            'ProductProfile' => 'non-physical-goods',
            'ProductCategory' => 'Software',
            'ProductList' => [[
                'ProductName' => mb_substr($order->item_name, 0, 100),
                'NoOfItem' => '1',
                'ProductProfile' => 'non-physical-goods',
                'ProductCategory' => 'Software',
                'ProductPrice' => (string) $order->amount,
            ]],
        ];

        $response = Http::timeout(30)->acceptJson()
            ->withToken($this->token())
            ->withHeaders(['x-hash' => $this->hash($order->merchant_txn_id)])
            ->post($this->baseUrl().'/v1/EPSEngine/InitializeEPS', $payload);

        $data = (array) $response->json();
        $order->update(['payment_payload' => array_merge((array) $order->payment_payload, ['init' => $data])]);

        $redirect = $data['RedirectURL'] ?? $data['redirectURL'] ?? $data['redirectUrl'] ?? null;
        if (! $redirect) {
            throw new RuntimeException('EPS did not return a payment URL: '.($data['ErrorMessage'] ?? $data['errorMessage'] ?? $response->body()));
        }

        if (! empty($data['TransactionId'])) {
            $order->update(['gateway_txn_id' => $data['TransactionId']]);
        }

        return $redirect;
    }

    /** Asks EPS for the authoritative status of a transaction. */
    public function verify(string $merchantTransactionId): array
    {
        $response = Http::timeout(30)->acceptJson()
            ->withToken($this->token())
            ->withHeaders(['x-hash' => $this->hash($merchantTransactionId)])
            ->get($this->baseUrl().'/v1/EPSEngine/CheckMerchantTransactionStatus', [
                'merchantTransactionId' => $merchantTransactionId,
            ]);

        return (array) $response->json();
    }

    public function isSuccessful(array $status, Order $order): bool
    {
        $state = strtolower((string) ($status['Status'] ?? $status['status'] ?? ''));
        $amount = (float) ($status['TotalAmount'] ?? $status['totalAmount'] ?? $order->amount);

        return $state === 'success' && abs($amount - (float) $order->amount) < 0.01;
    }
}
