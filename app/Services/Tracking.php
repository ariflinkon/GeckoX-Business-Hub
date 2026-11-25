<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Server-side conversion events (Meta Conversions API, TikTok Events API).
 * Browser pixels fire the same events with the same event_id, so the platforms de-duplicate.
 * Browser-side events are queued with Tracking::flash() and printed by the layout.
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

    public function send(string $event, array $user, array $custom, string $eventId, ?Request $request = null): void
    {
        $request ??= request();
        $this->meta($event, $user, $custom, $eventId, $request);
        $this->tiktok($event, $user, $custom, $eventId, $request);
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

    protected function meta(string $event, array $user, array $custom, string $eventId, Request $request): void
    {
        $pixel = setting('tracking.meta_pixel_id');
        $token = setting('tracking.meta_capi_token');
        if (! $pixel || ! $token) {
            return;
        }

        $payload = [
            'data' => [[
                'event_name' => $event,
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => $user['url'] ?? $request->fullUrl(),
                'user_data' => array_filter([
                    'em' => $this->norm($user['email'] ?? null),
                    'ph' => $this->phone($user['phone'] ?? null),
                    'fn' => $this->norm(explode(' ', (string) ($user['name'] ?? ''))[0] ?? null),
                    'country' => $this->norm($user['country'] ?? null),
                    'client_ip_address' => $user['ip'] ?? $request->ip(),
                    'client_user_agent' => $user['ua'] ?? $request->userAgent(),
                    'fbp' => $user['fbp'] ?? $request->cookie('_fbp'),
                    'fbc' => $user['fbc'] ?? $request->cookie('_fbc'),
                ]),
                'custom_data' => $custom,
            ]],
        ];
        if ($code = setting('tracking.meta_test_event_code')) {
            $payload['test_event_code'] = $code;
        }

        $this->post("https://graph.facebook.com/v21.0/{$pixel}/events?access_token={$token}", $payload);
    }

    protected function tiktok(string $event, array $user, array $custom, string $eventId, Request $request): void
    {
        $pixel = setting('tracking.tiktok_pixel_id');
        $token = setting('tracking.tiktok_events_token');
        if (! $pixel || ! $token) {
            return;
        }

        $map = ['Purchase' => 'CompletePayment', 'Lead' => 'SubmitForm', 'InitiateCheckout' => 'InitiateCheckout', 'Contact' => 'Contact'];

        $this->post('https://business-api.tiktok.com/open_api/v1.3/event/track/', [
            'event_source' => 'web',
            'event_source_id' => $pixel,
            'data' => [[
                'event' => $map[$event] ?? $event,
                'event_time' => time(),
                'event_id' => $eventId,
                'user' => array_filter([
                    'email' => $this->norm($user['email'] ?? null),
                    'phone' => $this->phone($user['phone'] ?? null),
                    'ip' => $user['ip'] ?? $request->ip(),
                    'user_agent' => $user['ua'] ?? $request->userAgent(),
                    'ttp' => $request->cookie('_ttp'),
                ]),
                'page' => ['url' => $user['url'] ?? $request->fullUrl()],
                'properties' => $custom,
            ]],
        ], ['Access-Token' => $token]);
    }

    protected function post(string $url, array $payload, array $headers = []): void
    {
        try {
            Http::timeout(5)->withHeaders($headers)->asJson()->post($url, $payload);
        } catch (Throwable $e) {
            Log::warning('Conversion event failed: '.$e->getMessage());
        }
    }
}
