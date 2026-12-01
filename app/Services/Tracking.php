<?php

namespace App\Services;

use App\Models\TrackingEvent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

use function Illuminate\Support\defer;

/**
 * Server-side conversion events (Meta Conversions API, TikTok Events API, GA4 Measurement Protocol).
 * Browser pixels fire the same events with the same event_id, so the platforms de-duplicate.
 * Browser-side events are queued with Tracking::flash() and printed by the layout.
 * Calls run after the response is sent and each one is logged in Admin → Conversion log.
 */
class Tracking
{
    /** Queue a browser pixel event for the next page view. */
    public static function flash(string $event, array $data = [], ?string $eventId = null): void
    {
        $events = session('gx_track', []);
        $events[] = ['event' => $event, 'data' => $data, 'id' => $eventId];
        session()->flash('gx_track', $events);
    }

    /** Browser IDs worth keeping with an order, read from the visitor's cookies. */
    public static function browserIds(Request $request): array
    {
        return array_filter([
            'fbp' => $request->cookie('_fbp'),
            'fbc' => $request->cookie('_fbc') ?: (($id = $request->query('fbclid')) ? 'fb.1.'.(time() * 1000).'.'.$id : null),
            'ttp' => $request->cookie('_ttp'),
            'ga' => self::gaClientId($request->cookie('_ga')),
            'ua' => mb_substr((string) $request->userAgent(), 0, 300) ?: null,
        ]);
    }

    /** "GA1.1.123456.1700000000" → "123456.1700000000" */
    public static function gaClientId(?string $cookie): ?string
    {
        return $cookie && preg_match('/^GA\d\.\d\.(\d+\.\d+)$/', $cookie, $m) ? $m[1] : null;
    }

    public function send(string $event, array $user, array $custom, string $eventId, ?Request $request = null, ?Model $subject = null): void
    {
        if (! \App\Support\TrackEvents::enabled($event)) {
            return;
        }
        $request ??= request();
        // Read everything from the request now; the calls themselves run after the response.
        $user = array_filter($user, fn ($v) => $v !== null && $v !== '') + self::browserIds($request) + ['ip' => $request->ip(), 'url' => $request->fullUrl()];
        $calls = array_filter([
            $this->meta($event, $user, $custom, $eventId),
            $this->tiktok($event, $user, $custom, $eventId),
            $this->ga4($event, $user, $custom, $eventId),
        ]);
        if (! $calls) {
            return;
        }

        defer(function () use ($calls, $event, $eventId, $custom, $subject) {
            foreach ($calls as $call) {
                $this->post($call, $event, $eventId, $custom, $subject);
            }
        }, always: true);
    }

    protected function norm(?string $v): ?string
    {
        $v = trim(mb_strtolower((string) $v));

        return $v === '' ? null : hash('sha256', $v);
    }

    protected function phone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            $digits = '88'.$digits; // Bangladesh local format → E.164 without +
        }

        return hash('sha256', $digits);
    }

    protected function meta(string $event, array $user, array $custom, string $eventId): ?array
    {
        $pixel = setting('tracking.meta_pixel_id');
        $token = setting('tracking.meta_capi_token');
        $name = \App\Support\TrackEvents::MAP[$event][1] ?? null;
        if (! $pixel || ! $token || ! $name) {
            return null;
        }

        $payload = [
            'data' => [[
                'event_name' => $name,
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => $user['url'],
                'user_data' => array_filter([
                    'em' => $this->norm($user['email'] ?? null),
                    'ph' => $this->phone($user['phone'] ?? null),
                    'fn' => $this->norm(explode(' ', (string) ($user['name'] ?? ''))[0] ?? null),
                    'country' => $this->norm($user['country'] ?? null),
                    'external_id' => $this->norm(isset($user['id']) ? (string) $user['id'] : null),
                    'client_ip_address' => $user['ip'] ?? null,
                    'client_user_agent' => $user['ua'] ?? null,
                    'fbp' => $user['fbp'] ?? null,
                    'fbc' => $user['fbc'] ?? null,
                ]),
                'custom_data' => \App\Support\TrackEvents::forMeta($custom),
            ]],
        ];
        if ($code = setting('tracking.meta_test_event_code')) {
            $payload['test_event_code'] = $code;
        }

        return ['platform' => 'meta', 'url' => "https://graph.facebook.com/v21.0/{$pixel}/events?access_token={$token}", 'payload' => $payload];
    }

    protected function tiktok(string $event, array $user, array $custom, string $eventId): ?array
    {
        $pixel = setting('tracking.tiktok_pixel_id');
        $token = setting('tracking.tiktok_events_token');
        $name = \App\Support\TrackEvents::MAP[$event][2] ?? null;
        if (! $pixel || ! $token || ! $name) {
            return null;
        }

        return ['platform' => 'tiktok', 'url' => 'https://business-api.tiktok.com/open_api/v1.3/event/track/', 'headers' => ['Access-Token' => $token], 'payload' => [
            'event_source' => 'web',
            'event_source_id' => $pixel,
            'data' => [[
                'event' => $name,
                'event_time' => time(),
                'event_id' => $eventId,
                'user' => array_filter([
                    'email' => $this->norm($user['email'] ?? null),
                    'phone' => $this->phone($user['phone'] ?? null),
                    'ip' => $user['ip'] ?? null,
                    'user_agent' => $user['ua'] ?? null,
                    'ttp' => $user['ttp'] ?? null,
                ]),
                'page' => ['url' => $user['url']],
                'properties' => \App\Support\TrackEvents::forTikTok($custom),
            ]],
        ]];
    }

    /**
     * GA4 gets the purchase, sign-ups and refunds from the server. Google de-duplicates purchases by transaction ID,
     * so the browser and server copies count once; the browser-only events (views, checkout steps) stay in the browser.
     */
    protected function ga4(string $event, array $user, array $custom, string $eventId): ?array
    {
        $id = setting('tracking.ga4_id');
        $secret = setting('tracking.ga4_api_secret');
        if (! $id || ! $secret || ! in_array($event, ['Purchase', 'Refund', 'StartTrial', 'Subscribe'], true)) {
            return null;
        }

        return ['platform' => 'ga4', 'url' => 'https://www.google-analytics.com/mp/collect?'.http_build_query(['measurement_id' => $id, 'api_secret' => $secret]), 'payload' => array_filter([
            'client_id' => $user['ga'] ?? (random_int(100000000, 999999999).'.'.time()),
            'user_id' => isset($user['id']) ? (string) $user['id'] : null,
            'events' => [[
                'name' => \App\Support\TrackEvents::MAP[$event][3],
                'params' => \App\Support\TrackEvents::forGa4($custom, $eventId),
            ]],
        ])];
    }

    protected function post(array $call, string $event, string $eventId, array $custom, ?Model $subject): void
    {
        $status = null;
        $body = null;
        try {
            $response = Http::timeout(5)->withHeaders($call['headers'] ?? [])->asJson()->post($call['url'], $call['payload']);
            $status = $response->status();
            $body = $response->body();
            // TikTok answers 200 with a non-zero "code" when it rejects the event.
            $ok = $response->successful() && ($call['platform'] !== 'tiktok' || (int) $response->json('code', 0) === 0);
        } catch (Throwable $e) {
            $ok = false;
            $body = $e->getMessage();
        }

        try {
            TrackingEvent::create([
                'platform' => $call['platform'],
                'event' => $event,
                'event_id' => $eventId,
                'status' => $ok ? 'sent' : 'failed',
                'http_status' => $status,
                'value' => $custom['value'] ?? null,
                'currency' => $custom['currency'] ?? null,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                // Never keep tokens: only the platform's answer, trimmed.
                'response' => Str::limit(trim(str_replace((string) setting('tracking.meta_capi_token'), '***', (string) $body)), 480, '…') ?: null,
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
