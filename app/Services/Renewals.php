<?php

namespace App\Services;

use App\Mail\RenewalReminderMail;
use App\Models\License;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Reminders before fixed-period licenses and subscriptions end: e-mail with the renewal prices, and the SMS / WhatsApp template. */
class Renewals
{
    public function __construct(protected SmsGateway $sms) {}

    /** @return array{emails:int, texts:int} */
    public function run(): array
    {
        $r = ['emails' => 0, 'texts' => 0];
        if (setting('license.renew_email', true)) {
            foreach ($this->days((string) setting('license.renew_days', '14,3')) as $d) {
                $this->due($d)->each(function (License $l) use ($d, &$r) {
                    $r['emails'] += $this->email($l, $d) ? 1 : 0;
                });
            }
        }
        foreach ($this->days((string) setting('sms.reminder_days', '7,1')) as $d) {
            $this->due($d)->each(function (License $l) use ($d, &$r) {
                $r['texts'] += $this->text($l, $d) ? 1 : 0;
            });
        }

        return $r;
    }

    protected function days(string $list): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', $list)), fn ($d) => $d > 0 && $d <= 90)));
    }

    protected function due(int $days)
    {
        return License::with('user')->where('status', 'active')->whereIn('type', ['term', 'subscription'])
            ->whereBetween('expires_at', [now()->addDays($days)->startOfDay(), now()->addDays($days)->endOfDay()])->lazyById(200);
    }

    /** One reminder per license, end date and step, whatever the channel. */
    protected function once(string $channel, License $l, int $d): bool
    {
        return cache()->add('renew:'.$channel.':'.$l->license_id.':'.$l->expires_at->timestamp.':'.$d, 1, now()->addDays(100));
    }

    public function email(License $l, int $days): bool
    {
        if (! $l->user?->email || ! $this->once('mail', $l, $days)) {
            return false;
        }
        try {
            Mail::to($l->user->email)->send(new RenewalReminderMail($l));

            return true;
        } catch (Throwable $e) {
            Log::warning('Renewal e-mail failed for '.$l->license_id.': '.$e->getMessage());

            return false;
        }
    }

    protected function text(License $l, int $days): bool
    {
        if (! $l->user?->phone || ! $this->once('sms', $l, $days)) {
            return false;
        }

        return (bool) $this->sms->template('license_expiring', $l->user->phone, [
            'product' => $l->product_name ?: $l->product_code,
            'date' => $l->expires_at->format('d M Y'),
            'link' => $l->quickRenewUrl(),
        ], ['user' => $l->user, 'related' => $l]);
    }

    /**
     * The license server says a license is about to end (license.expiring: 14, 7, 3 and 1 days before) or has ended
     * (license.expired, trial.expired). The customer gets the e-mail and the SMS / WhatsApp template with a one-click
     * renewal (or trial upgrade) link; each step goes out once, whether it came from here or from the daily run.
     */
    public function fromWebhook(License $l, string $type, array $data): array
    {
        $r = ['emails' => 0, 'texts' => 0];
        if (! setting('license.webhook_reminders', true) || ! $l->user || ! $l->expires_at) {
            return $r;
        }
        $days = $type === 'license.expiring' ? max(0, (int) ($data['days_left'] ?? $l->daysLeft() ?? 0)) : 0;
        if (! $l->renewable() && ! $l->upgradeable()) {
            return $r;
        }
        if (setting('license.renew_email', true) && $this->email($l, $days)) {
            $r['emails']++;
        }
        if ($this->text($l, $days)) {
            $r['texts']++;
        }

        return $r;
    }
}
