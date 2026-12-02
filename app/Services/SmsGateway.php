<?php

namespace App\Services;

use App\Models\MarketingMessage;
use App\Models\Order;
use App\Models\SmsDevice;
use App\Models\SmsInbox;
use App\Models\SmsMessage;
use App\Models\SmsOptout;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Own SMS gateway: the website queues messages, Android phones with a SIM fetch them, send them through
 * the operator and report back. No third-party SMS provider.
 *
 * SMS are only for promotions and service notices (never sign-up / sign-in codes: accounts use e-mail, Google or Facebook).
 * Service notices go before marketing.
 * Each phone has its own per-minute and per-day limit; several phones share the queue.
 * All numbers and limits come from Admin → Settings → SMS gateway (sms.* settings).
 */
class SmsGateway
{
    public const CHANNELS = ['sms' => 'SMS', 'whatsapp' => 'WhatsApp'];

    /** A paid order counts as "bought from" a message when it comes within this many days of it. */
    public const PURCHASE_WINDOW_DAYS = 7;

    public function enabled(string $channel = 'sms'): bool
    {
        return (bool) setting($channel === 'whatsapp' ? 'sms.whatsapp_enabled' : 'sms.enabled', false);
    }

    /** Bangladesh numbers become 8801XXXXXXXXX; other numbers keep their digits (country code included). */
    public static function normalize(?string $phone): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        if (preg_match('/^01[3-9]\d{8}$/', $d)) {
            return '88'.$d;
        }
        if (preg_match('/^8801[3-9]\d{8}$/', $d)) {
            return $d;
        }
        if (preg_match('/^00(\d{8,15})$/', $d, $m)) {
            return $m[1];
        }

        return strlen($d) >= 8 && strlen($d) <= 15 ? $d : null;
    }

    public function isOptedOut(string $phone): bool
    {
        return SmsOptout::where('phone', self::normalize($phone))->exists();
    }

    /**
     * Put a message in the queue. Returns null when it must not be sent (bad number, gateway off, or a marketing
     * message to someone who replied STOP).
     */
    public function queue(string $to, string $body, string $purpose = 'marketing', array $options = []): ?SmsMessage
    {
        $phone = self::normalize($to);
        $purpose = array_key_exists($purpose, SmsMessage::PRIORITY) ? $purpose : 'marketing';
        $channel = ($options['channel'] ?? 'sms') === 'whatsapp' ? 'whatsapp' : 'sms';
        $body = trim($body);
        if (! $phone || $body === '' || (! $this->enabled($channel) && empty($options['force']))) {
            return null;
        }
        if ($purpose === 'marketing') {
            if ($this->isOptedOut($phone)) {
                return null;
            }
            if ($sig = trim((string) t(setting('sms.marketing_footer')))) {
                $body .= "\n".$sig;
            }
        }

        $related = $options['related'] ?? null;
        $user = $options['user'] ?? null;
        $ttl = (int) setting('sms.ttl_hours', 48) * 60;

        return SmsMessage::create([
            'uuid' => (string) Str::uuid(),
            'channel' => $channel,
            'to' => $phone,
            'body' => mb_substr($body, 0, $channel === 'whatsapp' ? 4000 : 1530),
            'purpose' => $purpose,
            'priority' => $options['priority'] ?? SmsMessage::PRIORITY[$purpose],
            'status' => 'queued',
            'user_id' => $user instanceof User ? $user->id : $user,
            'related_type' => $related instanceof Model ? $related->getMorphClass() : null,
            'related_id' => $related instanceof Model ? $related->getKey() : null,
            'parts' => SmsMessage::partsFor($body),
            'send_after' => $options['send_after'] ?? null,
            'skip_quiet_hours' => ! empty($options['now']),
            'expires_at' => $options['expires_at'] ?? now()->addMinutes(max(1, $ttl)),
        ]);
    }

    /** Queue a message from an editable template in Admin → Outreach Hub → Templates. */
    public function template(string $name, string $to, array $vars = [], array $options = []): ?SmsMessage
    {
        if (! setting("sms.templates.$name.enabled", false)) {
            return null;
        }
        $locale = $options['locale'] ?? app()->getLocale();
        $text = (string) t(setting("sms.templates.$name.text"), $locale);
        // WhatsApp can have its own text; empty means the same as the SMS.
        $waText = (string) t(setting("sms.templates.$name.whatsapp_text"), $locale) ?: $text;
        $fill = fn (string $t) => strtr($t, collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all());

        $purpose = $options['purpose'] ?? 'transactional';
        $wa = setting("sms.templates.$name.whatsapp", false) && $waText !== '' ? $this->queue($to, $fill($waText), $purpose, ['channel' => 'whatsapp'] + $options) : null;
        $sms = setting("sms.templates.$name.sms", true) && $text !== '' ? $this->queue($to, $fill($text), $purpose, ['channel' => 'sms'] + $options) : null;

        return $sms ?? $wa;
    }

    // ------------------------------------------------------------------ phone side

    /**
     * Hand the next messages to a phone, within its limits. Claimed messages are "sending" until the phone reports;
     * if it never does, maintain() puts them back in the queue.
     *
     * @return Collection<int, SmsMessage>
     */
    public function claim(SmsDevice $device, int $max = 10): Collection
    {
        $channel = $device->channel ?: 'sms';
        if (! $this->enabled($channel) || ! $device->is_active) {
            return collect();
        }
        $now = now();
        $room = min(
            max(1, min(50, $max, (int) setting('sms.claim_batch', 5))),
            $device->per_minute - $device->sentSince($now->copy()->subMinute()),
            $device->per_day - $device->sentSince($now->copy()->startOfDay()),
        );
        if ($room <= 0) {
            return collect();
        }

        // Marketing only from a sender that allows it, and outside quiet hours unless the admin pressed "Send now".
        $quiet = $this->quietHours($now, $channel);
        $ids = SmsMessage::query()
            ->where('status', 'queued')
            ->where('channel', $channel)
            ->where(fn ($q) => $q->where('purpose', 'transactional')->when($device->allow_marketing, fn ($q) => $q->orWhere(
                fn ($q) => $q->where('purpose', 'marketing')->when($quiet, fn ($q) => $q->where('skip_quiet_hours', true))
            )))
            ->where(fn ($q) => $q->whereNull('sms_device_id')->orWhere('sms_device_id', $device->id))
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', $now))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $now))
            ->orderBy('priority')->orderBy('id')
            ->limit($room)->pluck('id');
        if ($ids->isEmpty()) {
            return collect();
        }

        // Two phones can poll at the same moment: only rows still "queued" are taken, marked with this claim's token.
        $token = Str::random(32);
        SmsMessage::whereIn('id', $ids)->where('status', 'queued')->update([
            'status' => 'sending', 'sms_device_id' => $device->id, 'claim_token' => $token, 'claimed_at' => $now,
            'attempts' => DB::raw('attempts + 1'), 'updated_at' => $now,
        ]);

        return SmsMessage::where('claim_token', $token)->orderBy('priority')->orderBy('id')->get();
    }

    /** sent | delivered | read (WhatsApp) | failed, reported by the phone or server that holds the message. Returns false for unknown ids. */
    public function report(SmsDevice $device, string $uuid, string $status, ?string $error = null, ?Carbon $at = null): bool
    {
        $msg = SmsMessage::where('uuid', $uuid)->where('sms_device_id', $device->id)->first();
        if (! $msg || in_array($msg->status, ['cancelled'], true)) {
            return false;
        }
        $at ??= now();

        switch ($status) {
            case 'sent':
                if ($msg->status === 'sending' || $msg->status === 'queued') {
                    $msg->forceFill(['status' => 'sent', 'sent_at' => $at, 'error' => null])->save();
                }
                break;
            case 'delivered':
                $msg->forceFill(['status' => 'delivered', 'sent_at' => $msg->sent_at ?? $at, 'delivered_at' => $at, 'error' => null])->save();
                break;
            case 'read':
                // WhatsApp only (blue ticks): read implies delivered. A campaign message counts as opened.
                $msg->forceFill(['status' => 'delivered', 'sent_at' => $msg->sent_at ?? $at, 'delivered_at' => $msg->delivered_at ?? $at, 'read_at' => $msg->read_at ?? $at, 'error' => null])->save();
                if ($msg->related instanceof MarketingMessage && ! $msg->related->opened_at) {
                    $msg->related->forceFill(['opened_at' => $at])->save();
                }
                break;
            case 'failed':
                $this->failOrRetry($msg, $error ?: 'Failed on the phone');
                break;
            default:
                return false;
        }

        return true;
    }

    /** Store an SMS the phone received; STOP / START keywords change marketing consent. */
    public function receive(SmsDevice $device, string $from, string $body, ?Carbon $at = null): SmsInbox
    {
        $phone = self::normalize($from) ?? mb_substr($from, 0, 20);
        $word = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]/u', '', $body)));
        $stop = $this->keywords('sms.stop_keywords', 'stop,unsubscribe,বন্ধ');
        $start = $this->keywords('sms.start_keywords', 'start,চালু');
        $action = null;
        if (in_array($word, $stop, true)) {
            SmsOptout::firstOrCreate(['phone' => $phone], ['source' => 'reply']);
            SmsMessage::where('to', $phone)->where('purpose', 'marketing')->where('status', 'queued')->update(['status' => 'cancelled', 'error' => 'Opted out']);
            $action = 'unsubscribed';
        } elseif (in_array($word, $start, true)) {
            SmsOptout::where('phone', $phone)->delete();
            $action = 'resubscribed';
        }

        return SmsInbox::create(['sms_device_id' => $device->id, 'from' => $phone, 'body' => mb_substr($body, 0, 2000), 'received_at' => $at ?? now(), 'action' => $action]);
    }

    // ------------------------------------------------------------------ housekeeping (scheduled every minute)

    /** @return array{released:int, expired:int} */
    public function maintain(): array
    {
        $released = 0;
        $timeout = now()->subMinutes(max(1, (int) setting('sms.claim_timeout_minutes', 10)));
        SmsMessage::where('status', 'sending')->where('claimed_at', '<', $timeout)->limit(500)->get()
            ->each(function (SmsMessage $m) use (&$released) {
                $this->failOrRetry($m, 'The phone did not report back in time');
                $released++;
            });
        $expired = SmsMessage::where('status', 'queued')->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->update(['status' => 'failed', 'error' => 'Expired before a phone could send it', 'updated_at' => now()]);

        return ['released' => $released, 'expired' => $expired];
    }

    public function failOrRetry(SmsMessage $msg, string $error): void
    {
        $max = max(1, (int) setting('sms.max_attempts', 3));
        // A number that is not on WhatsApp will not be on it a minute later either.
        if ($msg->attempts < $max && $error !== 'NOT_ON_WHATSAPP') {
            $msg->forceFill([
                'status' => 'queued', 'sms_device_id' => null, 'claim_token' => null, 'error' => mb_substr($error, 0, 250),
                'send_after' => now()->addMinutes(2 ** max(0, $msg->attempts)),   // 2, 4, 8… minutes
            ])->save();
        } else {
            $msg->forceFill(['status' => 'failed', 'claim_token' => null, 'error' => mb_substr($error, 0, 250)])->save();
        }
    }

    /** Where each channel keeps its quiet hours: [settings group, key prefix, default from, default to]. */
    public const QUIET = [
        'sms' => ['sms', 'quiet_', '21:00', '09:00'],
        'whatsapp' => ['sms', 'whatsapp_quiet_', '21:00', '09:00'],
        'email' => ['marketing', 'quiet_', '', ''],
    ];

    /** A channel's quiet hours as ['21:00', '09:00'], or null when it has none. */
    public function quietWindow(string $channel = 'sms'): ?array
    {
        [$group, $prefix, $defFrom, $defTo] = self::QUIET[$channel] ?? self::QUIET['sms'];
        // Never saved: the default above; a cleared field means no quiet hours.
        $g = app(Settings::class)->group($group);
        $from = substr((string) (array_key_exists($prefix.'from', $g) ? $g[$prefix.'from'] : $defFrom), 0, 5);
        $to = substr((string) (array_key_exists($prefix.'to', $g) ? $g[$prefix.'to'] : $defTo), 0, 5);

        return ($from === '' || $to === '' || $from === $to) ? null : [$from, $to];
    }

    /** True while marketing on this channel must wait (each channel has its own quiet hours). */
    public function quietHours(?Carbon $now = null, string $channel = 'sms'): bool
    {
        if (! $w = $this->quietWindow($channel)) {
            return false;
        }
        [$from, $to] = $w;
        $t = ($now ?? now())->copy()->setTimezone(setting('general.timezone', 'Asia/Dhaka'))->format('H:i');

        return $from < $to ? ($t >= $from && $t < $to) : ($t >= $from || $t < $to);
    }

    /**
     * Why a queued message has not gone out yet, for the Outbox; null when nothing holds it back.
     *
     * @param  array<string, bool>  $senders  ['any' => an active sender, 'marketing' => one that also sends marketing]
     */
    public function waitReason(SmsMessage $m, array $senders, ?Carbon $now = null): ?string
    {
        $name = $m->channel === 'whatsapp' ? 'WhatsApp number' : 'phone';
        if (empty($senders['any'])) {
            return "No active $name to send it.";
        }
        if ($m->purpose !== 'marketing') {
            return null;
        }
        if (empty($senders['marketing'])) {
            return "Your $name has \"Also send marketing\" switched off.";
        }
        if (! $m->skip_quiet_hours && $this->quietHours($now, $m->channel)) {
            $to = $this->quietWindow($m->channel)[1];

            return "Quiet hours: goes out after $to. Press \"Send now\" to send it at once.";
        }

        return null;
    }

    /** @return list<string> */
    protected function keywords(string $key, string $default): array
    {
        return array_values(array_filter(array_map(fn ($w) => mb_strtolower(trim($w)), explode(',', (string) setting($key, $default)))));
    }

    /**
     * Credit a paid order to the SMS and WhatsApp messages sent to the buyer (same number or same account) in the last
     * few days, so the reports can show who bought. Never throws: a report must never break a payment.
     */
    public function creditPurchase(Order $order): int
    {
        try {
            $phone = self::normalize($order->phone);
            if (! $phone && ! $order->user_id) {
                return 0;
            }
            $at = $order->paid_at ?? now();

            return SmsMessage::query()
                ->whereNull('purchased_at')->whereNotNull('sent_at')
                ->whereBetween('sent_at', [$at->copy()->subDays(self::PURCHASE_WINDOW_DAYS), $at])
                ->where(fn ($q) => $q->when($phone, fn ($q) => $q->orWhere('to', $phone))->when($order->user_id, fn ($q) => $q->orWhere('user_id', $order->user_id)))
                ->update(['purchased_at' => $at, 'order_id' => $order->id]);
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }
}
