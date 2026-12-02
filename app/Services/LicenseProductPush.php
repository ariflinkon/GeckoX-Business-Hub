<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Sends a product made or changed on geckox.net to the License Panel (PUT /store/v1/products/{code}), so it can be
 * licensed without typing it in twice. The other direction (panel → website) is CatalogSync.
 *
 * Only software sold with a license key is sent. A new product gets a code made from its address (PSEM-style for
 * Excel / desktop / Android, e.g. "POSPRO"; geckox-style for cloud, e.g. "pos-pro"); if the panel already uses it,
 * a number is added. The panel keeps its own trial and device policies; only the name, text, link and on/off go across.
 */
class LicenseProductPush
{
    public function __construct(protected StoreApi $api) {}

    /** Whether this product belongs on the License Panel. */
    public function applies(Product $product): bool
    {
        return $product->type === 'saas' && $product->delivery !== 'download' && $this->category($product) !== null;
    }

    /** @return array{ok:bool, code?:string, created?:bool, error?:string, skipped?:bool} */
    public function push(Product $product): array
    {
        if (! $this->applies($product) || ! $this->api->configured()) {
            return ['ok' => true, 'skipped' => true];
        }
        $category = $this->category($product);
        $device = in_array($category, ['excel', 'desktop', 'android'], true);
        $payload = [
            'category' => $category,
            'hosting' => $device ? null : ($product->hosting ?: $category),
            'name' => mb_substr((string) $product->tr('name', 'en'), 0, 160),
            'description' => mb_substr(strip_tags((string) $product->tr('tagline', 'en')), 0, 2000) ?: null,
            'download_url' => $device && str_starts_with((string) $product->download_url, 'https://') ? $product->download_url : null,
            'active' => (bool) $product->is_active,
        ];

        try {
            if ($product->license_product_code) {
                $r = $this->api->call('PUT', '/products/'.rawurlencode($product->license_product_code), $payload);
            } else {
                // A new code: never take over a product the panel already has.
                $base = $this->codeFor($product, $device);
                $r = null;
                for ($i = 1; $i <= 20 && ! $r; $i++) {
                    $code = $i === 1 ? $base : substr($base, 0, 16 - strlen((string) $i)).$i;
                    try {
                        $r = $this->api->call('PUT', '/products/'.rawurlencode($code), $payload + ['create_only' => true]);
                    } catch (StoreApiException $e) {
                        if ($e->errorCode !== 'CONFLICT') {
                            throw $e;
                        }
                    }
                }
                if (! $r) {
                    return ['ok' => false, 'error' => 'No free product code on the License Panel.'];
                }
            }
        } catch (StoreApiException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $product->forceFill([
            'license_product_code' => $r['product']['code'],
            'license_kind' => $r['product']['kind'] ?? ($device ? 'device' : 'subscription'),
            'license_synced_at' => now(),
        ])->saveQuietly();

        return ['ok' => true, 'code' => $r['product']['code'], 'created' => (bool) ($r['created'] ?? false)];
    }

    /** The panel category: excel, desktop, android, or cloud / self_hosted (by "Where it runs"). */
    public function category(Product $product): ?string
    {
        $keys = (array) $product->category?->license_keys;
        if (! $keys) {
            return null;
        }
        if (array_intersect($keys, ['cloud', 'self_hosted'])) {
            return $product->hosting === 'self_hosted' ? 'self_hosted' : 'cloud';
        }

        return in_array($keys[0], ['excel', 'desktop', 'android'], true) ? $keys[0] : null;
    }

    protected function codeFor(Product $product, bool $device): string
    {
        $slug = Str::slug((string) ($product->slug ?: $product->tr('name', 'en')));
        $code = $device ? strtoupper(str_replace('-', '', $slug)) : trim(substr($slug, 0, 16), '-');

        return substr($code, 0, 16) ?: ($device ? 'GXPRODUCT' : 'gx-product');
    }
}
