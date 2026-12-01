<?php

namespace App\Services;

use App\Models\License;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps the local copy of a customer's licenses in step with the License Panel.
 * The portal reads the local copy (fast); it is refreshed by webhooks and, as a fallback,
 * when the customer opens the portal and the copy is older than a few minutes.
 */
class LicenseSync
{
    public function __construct(protected StoreApi $api) {}

    public function refreshIfStale(User $user): void
    {
        if (! $this->api->configured()) {
            return;
        }
        if ($user->licenses_synced_at && $user->licenses_synced_at->gt(now()->subMinutes(max(1, (int) setting('license.license_refresh_minutes', 10))))) {
            return;
        }
        try {
            $this->refresh($user);
        } catch (Throwable $e) {
            Log::warning('License refresh failed for user '.$user->id.': '.$e->getMessage());
        }
    }

    /** Re-reads every license of this customer from the panel. */
    public function refresh(User $user): void
    {
        try {
            $data = $this->api->customer($user);
        } catch (StoreApiException $e) {
            if ($e->errorCode === 'NOT_FOUND') {      // the panel has never seen this customer: nothing to show
                $user->forceFill(['licenses_synced_at' => now()])->save();

                return;
            }
            throw $e;
        }

        $seen = [];
        foreach ((array) ($data['licenses'] ?? []) as $l) {
            if (empty($l['license_id'])) {
                continue;
            }
            $seen[] = $l['license_id'];
            $this->store($user, $l);
        }
        // Deleted or moved to another customer in the panel.
        License::where('user_id', $user->id)->whereNotIn('license_id', $seen ?: ['-'])->delete();
        $user->forceFill(['licenses_synced_at' => now()])->save();
    }

    /** Upsert one license object from the API (optionally with the full key we just received). */
    public function store(User $user, array $l, ?string $key = null, ?Order $order = null): License
    {
        $license = License::firstOrNew(['license_id' => (string) $l['license_id']]);
        $license->fill(License::attributesFrom($l));
        $license->user_id = $user->id;
        if ($order && ! $license->order_id) {
            $license->order_id = $order->id;
        }
        if ($key) {
            $license->setKey($key);
        }
        $license->save();

        return $license;
    }
}
