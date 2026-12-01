<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Plan;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Connects the website to the GeckoX License Dashboard (license.geckox.net).
 *
 * Driver "geckox" (default) speaks the dashboard's signed shop integration, the same protocol its
 * WooCommerce plugin uses:
 *   POST {base}/api/v1/integrations/woocommerce
 *   X-GX-Timestamp: unix seconds
 *   X-GX-Signature: hex HMAC-SHA256(secret, timestamp + "." + raw body)
 * Events: ping (lists products), order.paid (issues/renews licenses), order.refunded / order.cancelled.
 * The dashboard is idempotent per order line, so retrying a paid order never creates a second license.
 *
 * Driver "generic" posts a JSON template to any REST endpoint, for other license servers.
 */
class LicenseClient
{
    public function enabled(): bool
    {
        if (! setting('license.enabled') || ! setting('license.base_url')) {
            return false;
        }

        return match ($this->driver()) {
            'generic' => true,
            'store' => app(StoreApi::class)->configured(),
            default => (bool) setting('license.shop_secret'),
        };
    }

    /** store = License Panel 2.0 Store API (default) · geckox = older signed shop integration · generic = any REST API */
    public function driver(): string
    {
        $driver = (string) setting('license.driver', 'store');

        return in_array($driver, ['store', 'geckox', 'generic'], true) ? $driver : 'store';
    }

    /** License type sent to the dashboard: lifetime | term:N | renew:N | trial:MINUTES | plan:CODE[:MONTHS] */
    public static function specFor(?Plan $plan, bool $renewal = false): string
    {
        $spec = trim((string) $plan?->license_plan_code);
        if ($spec === '') {
            $spec = match ($plan?->billing_period) {
                'monthly' => 'term:1',
                'quarterly' => 'term:3',
                'half_yearly' => 'term:6',
                'yearly' => 'term:12',
                default => 'lifetime',
            };
        }
        if ($renewal && str_starts_with($spec, 'term:')) {
            $spec = 'renew:'.substr($spec, 5);
        }

        return $spec;
    }

    public function orderRef(Order $order): string
    {
        return preg_replace('/[^A-Za-z0-9_.#\/-]/', '', setting('license.order_prefix', 'WEB-').$order->number);
    }

    // ------------------------------------------------------------------ geckox driver

    public function signedPost(array $payload): array
    {
        $secret = (string) setting('license.shop_secret');
        if ($secret === '') {
            throw new RuntimeException('Add the shop secret from License Dashboard → System Settings → WooCommerce.');
        }
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $ts = (string) time();
        $url = rtrim((string) setting('license.base_url'), '/').'/'.ltrim((string) setting('license.shop_path', '/api/v1/integrations/woocommerce'), '/');

        $response = Http::timeout(30)->acceptJson()
            ->withHeaders([
                'X-GX-Timestamp' => $ts,
                'X-GX-Signature' => hash_hmac('sha256', $ts.'.'.$raw, $secret),
                'User-Agent' => 'GeckoX-Website/1.0',
            ])
            ->withBody($raw, 'application/json')
            ->post($url);

        $data = (array) $response->json();
        if (! ($data['ok'] ?? false)) {
            $err = $data['error']['message'] ?? ('HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
            throw new RuntimeException('License dashboard: '.$err);
        }

        return $data;
    }

    /** Lists the dashboard's active products (code + name). */
    public function ping(): array
    {
        if ($this->driver() === 'store') {
            $api = app(StoreApi::class);
            $api->ping();

            return ['ok' => true, 'products' => array_map(fn ($p) => ['code' => $p['code'], 'name' => $p['name']], $api->catalog())];
        }

        if ($this->driver() === 'generic') {
            $r = $this->genericHttp()->get('/');

            return ['ok' => $r->successful(), 'status' => $r->status(), 'products' => []];
        }

        $data = $this->signedPost(['event' => 'ping']);

        return ['ok' => true, 'server_time' => $data['server_time'] ?? null, 'products' => $data['products'] ?? []];
    }

    protected function customer(Order $order): array
    {
        return array_filter([
            'name' => $order->customer_name,
            'email' => $order->email,
            'mobile' => $order->phone,
            'pharmacy' => $order->company ?: $order->customer_name, // the dashboard's "business name" field
            'address' => $order->domain ? 'Website/domain: '.$order->domain : null,
        ]);
    }

    /** Issues (or renews) the license for a paid order. Returns key, ref, expires_at, status, message, raw. */
    public function issue(Order $order): array
    {
        if ($this->driver() === 'generic') {
            return $this->issueGeneric($order);
        }

        $data = $this->signedPost([
            'event' => 'order.paid',
            'product' => (string) ($order->product?->license_product_code ?: ''),
            'order' => ['id' => $this->orderRef($order), 'number' => $order->number],
            'customer' => $this->customer($order),
            'items' => [[
                'line_id' => '1',
                'license' => self::specFor($order->plan, (bool) $order->is_renewal),
                'qty' => 1,
                'name' => mb_substr($order->item_name, 0, 190),
            ]],
        ]);

        $item = $data['items'][0] ?? [];
        $status = $item['status'] ?? 'error';
        if (! in_array($status, ['issued', 'renewed'], true)) {
            throw new RuntimeException('License dashboard did not issue the license ('.$status.'): '.($item['message'] ?? 'no message'));
        }

        return [
            'key' => $item['key'] ?? null,                      // null for renewals: the customer keeps their current key
            'ref' => $item['license_id'] ?? null,
            'hint' => $item['key_hint'] ?? null,
            'expires_at' => ! empty($item['expires_at']) ? Carbon::createFromTimestamp((int) $item['expires_at']) : null,
            'status' => $item['license_status'] ?? $status,
            'message' => $item['message'] ?? null,
            'raw' => array_merge($data, ['items' => [Arr::except($item, ['key'])]]),
        ];
    }

    /** Tells the dashboard an order was refunded or cancelled (it suspends licenses it issued). */
    public function reverse(Order $order, string $why = 'refunded'): array
    {
        if ($this->driver() === 'generic') {
            return [];
        }

        return $this->signedPost([
            'event' => $why === 'cancelled' ? 'order.cancelled' : 'order.refunded',
            'order' => ['id' => $this->orderRef($order), 'number' => $order->number],
        ]);
    }

    // ------------------------------------------------------------------ generic driver

    protected function genericHttp(): PendingRequest
    {
        $request = Http::timeout(25)->acceptJson()->asJson()->baseUrl(rtrim((string) setting('license.base_url'), '/'));
        $key = (string) setting('license.api_key');

        return match (setting('license.auth_style', 'bearer')) {
            'header' => $request->withHeaders([setting('license.auth_header', 'X-API-KEY') => $key]),
            'query' => $request->withQueryParameters(['api_key' => $key]),
            default => $request->withToken($key),
        };
    }

    public function variables(Order $order): array
    {
        $plan = $order->plan;
        $product = $order->product;

        return [
            'order_number' => $order->number,
            'customer_name' => $order->customer_name,
            'email' => $order->email,
            'phone' => (string) $order->phone,
            'company' => (string) $order->company,
            'domain' => (string) $order->domain,
            'product_code' => (string) ($product?->license_product_code ?: $product?->slug),
            'plan_code' => self::specFor($plan, (bool) $order->is_renewal),
            'billing_period' => (string) $plan?->billing_period,
            'duration_days' => $plan?->durationDays(),
            'max_activations' => $plan?->max_activations,
            'amount' => (float) $order->amount,
            'currency' => $order->currency,
        ];
    }

    /**
     * Fill the JSON template. A placeholder that is the whole JSON string ("{{duration_days}}")
     * keeps its type (number/null); placeholders inside longer strings are inserted as text.
     */
    public function renderTemplate(string $template, array $vars): array
    {
        $json = preg_replace_callback('/"\{\{\s*(\w+)\s*\}\}"/', fn ($m) => json_encode($vars[$m[1]] ?? null, JSON_UNESCAPED_UNICODE), $template);
        $json = preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/', fn ($m) => trim(json_encode((string) ($vars[$m[1]] ?? ''), JSON_UNESCAPED_UNICODE), '"'), $json);
        $data = json_decode($json, true);
        if (! is_array($data)) {
            throw new RuntimeException('License request template is not valid JSON.');
        }

        return $data;
    }

    protected function issueGeneric(Order $order): array
    {
        $body = $this->renderTemplate((string) setting('license.issue_template'), $this->variables($order));
        $response = $this->genericHttp()->send(strtoupper((string) setting('license.issue_method', 'POST')), (string) setting('license.issue_path'), ['json' => $body]);
        $data = (array) $response->json();
        if ($response->failed()) {
            throw new RuntimeException('License server returned HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }
        $key = Arr::get($data, (string) setting('license.key_path')) ?? Arr::get($data, 'license_key') ?? Arr::get($data, 'key');
        if (! $key) {
            throw new RuntimeException('License server replied without a license key.');
        }
        $exp = Arr::get($data, (string) setting('license.expiry_path'));

        return [
            'key' => (string) $key, 'ref' => null, 'hint' => substr((string) $key, -4),
            'expires_at' => $exp ? (is_numeric($exp) ? Carbon::createFromTimestamp((int) $exp) : Carbon::parse($exp)) : null,
            'status' => Arr::get($data, (string) setting('license.status_path')) ?? 'active',
            'message' => null, 'raw' => $data,
        ];
    }
}
