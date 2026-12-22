<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Client for the GeckoX License Panel "geckox.net Store API" (license.geckox.net/api/store/v1).
 * Contract: docs/store-api.md in the GeckoX-License-Panel repository.
 *
 * Every request is signed:
 *   X-GX-Key, X-GX-Timestamp, X-GX-Nonce (one-time),
 *   X-GX-Signature = hex HMAC-SHA256(secret, METHOD\nPATH_AND_QUERY\nTS\nNONCE\nhex(SHA-256(body)))
 *
 * Credentials come from the environment (GX_STORE_KEY_ID, GX_STORE_SECRET, GX_WEBHOOK_SECRET) or,
 * when those are empty, from Admin → System Settings → License server, where they are stored encrypted.
 */
class StoreApi
{
    public const PREFIX = '/api/store/v1';

    public function baseUrl(): string
    {
        return rtrim((string) (config('services.gx_store.url') ?: setting('license.base_url', 'https://license.geckox.net')), '/');
    }

    public function keyId(): ?string
    {
        return config('services.gx_store.key_id') ?: (setting('license.store_key_id') ?: null);
    }

    public function secret(): ?string
    {
        return config('services.gx_store.secret') ?: self::decrypt(setting('license.store_secret_enc'));
    }

    public function webhookSecret(): ?string
    {
        return config('services.gx_store.webhook_secret') ?: self::decrypt(setting('license.webhook_secret_enc'));
    }

    public function configured(): bool
    {
        return (bool) ($this->keyId() && $this->secret());
    }

    public static function decrypt(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null;
        }
    }

    /** The account id the panel knows this website user by. */
    public static function externalId(User $user): string
    {
        return 'u'.$user->getKey();
    }

    // ------------------------------------------------------------------ transport

    /**
     * Signed call. Returns the decoded JSON on {"ok":true}; throws StoreApiException otherwise.
     *
     * @param  array<string,mixed>|null  $body
     */
    public function call(string $method, string $path, ?array $body = null, array $query = []): array
    {
        if (! $this->configured()) {
            throw new StoreApiException('NOT_CONFIGURED', 'Add the Store API key in Admin → System Settings → License server.', 0);
        }
        $method = strtoupper($method);
        $pathAndQuery = self::PREFIX.$path.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        $raw = $body === null ? '' : json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $ts = (string) time();
        $nonce = Str::random(32);
        $signature = hash_hmac('sha256', $method."\n".$pathAndQuery."\n".$ts."\n".$nonce."\n".hash('sha256', $raw), (string) $this->secret());

        try {
            $request = Http::timeout(20)->connectTimeout(6)->acceptJson()->withHeaders([
                'X-GX-Key' => (string) $this->keyId(),
                'X-GX-Timestamp' => $ts,
                'X-GX-Nonce' => $nonce,
                'X-GX-Signature' => $signature,
                'User-Agent' => 'GeckoX-Website/2.0',
            ]);
            if ($raw !== '') {
                $request = $request->withBody($raw, 'application/json');
            }
            $response = $request->send($method, $this->baseUrl().$pathAndQuery);
        } catch (Throwable $e) {
            throw new StoreApiException('NETWORK', 'Could not reach the license server: '.$e->getMessage(), 0, $e);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new StoreApiException('BAD_RESPONSE', 'License server answered HTTP '.$response->status().' without JSON.', $response->status());
        }
        if (! ($data['ok'] ?? false)) {
            throw new StoreApiException(
                (string) ($data['error']['code'] ?? 'ERROR'),
                (string) ($data['error']['message'] ?? 'License server error.'),
                $response->status(),
                null,
                (array) ($data['error'] ?? []),
            );
        }

        return $data;
    }

    // ------------------------------------------------------------------ endpoints

    public function ping(): array
    {
        return $this->call('GET', '/ping');
    }

    /** @return list<array<string,mixed>> active products with plans / license options */
    public function catalog(): array
    {
        return (array) ($this->call('GET', '/catalog')['products'] ?? []);
    }

    public function customerPayload(User $user): array
    {
        return array_filter([
            'external_id' => self::externalId($user),
            'name' => $user->name,
            'business' => $user->company ?: null,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'mobile' => $user->phone ?: null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    public function upsertCustomer(User $user): array
    {
        $payload = $this->customerPayload($user);
        unset($payload['external_id']);

        return (array) ($this->call('PUT', '/customers/'.rawurlencode(self::externalId($user)), $payload)['customer'] ?? []);
    }

    /** Profile plus every license (with devices). NOT_FOUND when the panel has never seen this customer. */
    public function customer(User $user): array
    {
        return $this->call('GET', '/customers/'.rawurlencode(self::externalId($user)));
    }

    /**
     * Deliver a paid order. $items follow the contract: product+license | product+plan(+months, hosting, trial) | renew+months.
     *
     * @param  list<array<string,mixed>>  $items
     */
    public function order(string $orderId, string $number, User $user, array $items): array
    {
        return $this->call('POST', '/orders', [
            'order' => ['id' => $orderId, 'number' => $number],
            'customer' => $this->customerPayload($user),
            'items' => $items,
        ]);
    }

    public function reverse(string $orderId, string $status = 'refunded'): array
    {
        return $this->call('POST', '/orders/'.rawurlencode($orderId).'/reverse', ['status' => $status === 'cancelled' ? 'cancelled' : 'refunded']);
    }

    public function license(User $user, string $licenseId): array
    {
        return (array) ($this->call('GET', '/licenses/'.rawurlencode($licenseId), null, ['customer' => self::externalId($user)])['license'] ?? []);
    }

    public function resetKey(User $user, string $licenseId): array
    {
        return $this->call('POST', '/licenses/'.rawurlencode($licenseId).'/reset-key', ['customer' => self::externalId($user)]);
    }

    public function releaseDevice(User $user, string $licenseId, int $deviceId): array
    {
        return $this->call('POST', '/licenses/'.rawurlencode($licenseId).'/devices/'.$deviceId.'/release', ['customer' => self::externalId($user)]);
    }

    /** @param array{device_id: string, public_key: string, platform: string, name?: string, app_version?: string} $device */
    public function registerDevice(User $user, string $licenseId, array $device): array
    {
        return $this->call('POST', '/licenses/'.rawurlencode($licenseId).'/devices', ['customer' => self::externalId($user)] + $device);
    }

    /** An app that signed out by itself. Not counted as a release by the customer. */
    public function signOutDevice(User $user, string $licenseId, int $deviceId): array
    {
        return $this->call('POST', '/licenses/'.rawurlencode($licenseId).'/devices/'.$deviceId.'/sign-out', ['customer' => self::externalId($user)]);
    }

    // ------------------------------------------------------------------ webhooks + single sign-on

    /** Checks X-GX-Signature = hex HMAC-SHA256(webhook secret, TIMESTAMP + "." + raw body) and a 5-minute clock window. */
    public function verifyWebhook(string $raw, string $timestamp, string $signature): bool
    {
        $secret = $this->webhookSecret();
        if (! $secret || ! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$raw, $secret), strtolower($signature));
    }

    /**
     * One-click sign-in link to the panel's admin for a staff member with the same e-mail there.
     * The panel checks the signature with the same API key, a 60-second window and a one-time nonce,
     * and still asks for the authenticator code when that admin has two-step sign-in on.
     */
    public function ssoUrl(string $email, string $next = '/admin'): string
    {
        if (! $this->configured()) {
            return $this->baseUrl().'/admin';
        }
        $ts = (string) time();
        $nonce = Str::random(32);
        $email = strtolower(trim($email));
        $sig = hash_hmac('sha256', "sso\n".$email."\n".$next."\n".$ts."\n".$nonce, (string) $this->secret());

        return $this->baseUrl().'/admin/sso?'.http_build_query([
            'k' => $this->keyId(), 'e' => $email, 'to' => $next, 't' => $ts, 'n' => $nonce, 's' => $sig,
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
