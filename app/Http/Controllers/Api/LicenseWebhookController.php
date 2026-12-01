<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\User;
use App\Services\LicenseSync;
use App\Services\StoreApi;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Receives signed events from the License Panel (activation, renewal, suspension, expiry…).
 * Answers 2xx quickly; anything else is retried by the panel with back-off.
 * The handler is deliberately simple: on any event it re-reads that customer's licenses.
 */
class LicenseWebhookController extends Controller
{
    public function __invoke(Request $request, StoreApi $api, LicenseSync $sync)
    {
        $raw = $request->getContent();
        if (! $api->verifyWebhook($raw, (string) $request->header('X-GX-Timestamp'), (string) $request->header('X-GX-Signature'))) {
            return response()->json(['ok' => false, 'error' => 'bad signature'], 401);
        }

        $event = json_decode($raw, true);
        $id = (string) ($event['id'] ?? $request->header('X-GX-Delivery') ?? '');
        $type = (string) ($event['type'] ?? $request->header('X-GX-Event') ?? '');
        if ($id === '' || $type === '') {
            return response()->json(['ok' => false, 'error' => 'missing id or type'], 400);
        }
        $externalId = (string) ($event['data']['customer']['external_id'] ?? '');

        try {
            DB::table('license_webhook_events')->insert([
                'event_id' => mb_substr($id, 0, 80), 'type' => mb_substr($type, 0, 60), 'external_id' => mb_substr($externalId, 0, 64) ?: null,
                'payload' => json_encode($event, JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (QueryException) {
            return response()->noContent();          // already processed: duplicates are expected
        }

        if ($type === 'ping') {
            DB::table('license_webhook_events')->where('event_id', $id)->update(['processed_at' => now()]);

            return response()->noContent();
        }

        $user = preg_match('/^u(\d+)$/', $externalId, $m) ? User::find((int) $m[1]) : null;
        try {
            if ($user) {
                // Apply the license in the event right away, then re-read the customer for devices and anything else.
                if (is_array($event['data']['license'] ?? null) && ! empty($event['data']['license']['license_id'])) {
                    $sync->store($user, $event['data']['license']);
                } elseif ($type === 'license.deleted' && ! empty($event['data']['license_id'])) {
                    License::where('user_id', $user->id)->where('license_id', $event['data']['license_id'])->delete();
                }
                $sync->refresh($user);
            }
            DB::table('license_webhook_events')->where('event_id', $id)->update(['processed_at' => now(), 'updated_at' => now()]);
        } catch (Throwable $e) {
            // Keep the event; the next portal visit or a later event refreshes the customer anyway.
            DB::table('license_webhook_events')->where('event_id', $id)->update(['error' => mb_substr($e->getMessage(), 0, 1000), 'updated_at' => now()]);
        }

        return response()->noContent();
    }
}
