<?php

namespace App\Services\Marketing;

use App\Mail\Transports\ProviderChainTransport;
use App\Models\MarketingMessage;
use App\Services\Mail\EmailProviders;
use App\Services\Mail\MailSetup;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one marketing e-mail (campaigns, automations) through the service chosen in Outreach → Channel Settings → Email:
 * the same service as order e-mail, the site's own mailbox, PHP mail() or the e-mail API providers (Brevo, Sender.net,
 * Mailjet, Mailtrap, Resend, with their own limits and failover). The website's own server is kept under the
 * per-minute and per-day limits set there (Hostinger mailboxes allow 1,000–3,000 a day). When the main choice is full,
 * the fallback takes over; when both are, the message waits for the next run.
 */
class Sender
{
    /** Choices for campaign e-mail. "smtp" is the old value for "the site's mail server", so it means the same as order e-mail. */
    public const CHOICES = [
        'smtp' => 'Same service as order e-mail',
        'mailbox' => 'My own mailbox (SMTP)',
        'php' => 'PHP mail() on the website server',
        'providers' => 'E-mail API providers with failover (Brevo, Sender.net, Mailjet, Mailtrap, Resend)',
    ];

    /** What a sent message records as "Sent through" (MessageReports filter). */
    public const PROVIDERS = [
        'smtp' => 'Site mail server',
        'php' => 'PHP mail()',
        'brevo' => 'Brevo',
        'sender' => 'Sender.net',
        'mailjet' => 'Mailjet',
        'mailtrap' => 'Mailtrap',
        'resend' => 'Resend',
        'sendlayer' => 'SendLayer (old)',
    ];

    /** The mail driver (MailSetup) a choice resolves to. */
    public static function driverFor(?string $choice): string
    {
        $choice = MailSetup::normalize($choice);

        return match ($choice) {
            'mailbox' => 'smtp',
            'php', 'providers' => $choice,
            default => MailSetup::driver(), // smtp / same: whatever order e-mail uses
        };
    }

    /** The choice that can take one more e-mail right now, or null when all are at their limit. */
    public function available(): ?string
    {
        $choices = array_unique(array_filter([MailSetup::normalize(setting('marketing.provider', 'smtp')), MailSetup::normalize(setting('marketing.fallback'))], fn ($c) => $c !== '' && $c !== 'none'));
        foreach ($choices as $choice) {
            $choice = $choice === 'same' ? 'smtp' : $choice;
            if ($this->configured($choice) && $this->hasRoom($choice)) {
                return $choice;
            }
        }

        return null;
    }

    public function configured(string $choice): bool
    {
        return match (self::driverFor($choice)) {
            'providers' => EmailProviders::chain() !== [],
            default => true,
        };
    }

    public function hasRoom(string $choice): bool
    {
        $driver = self::driverFor($choice);
        if ($driver === 'providers') {
            // At least one provider is under its limits (each one counts its own sends, order e-mail included).
            foreach (EmailProviders::chain() as $p) {
                if (! EmailProviders::blocker($p, [])) {
                    return true;
                }
            }

            return false;
        }
        // The website's own server: the per-minute / per-day limits from the settings.
        $perMinute = (int) setting('marketing.smtp_per_minute', 0);
        $perDay = (int) setting('marketing.smtp_per_day', 0);
        $sent = fn ($since) => MarketingMessage::whereIn('provider', ['smtp', 'php'])->where('sent_at', '>=', $since)->count();

        return (! $perMinute || $sent(now()->subMinute()) < $perMinute) && (! $perDay || $sent(now()->startOfDay()) < $perDay);
    }

    /** @return array{ok:bool, id:?string, error:?string, provider:string} */
    public function send(string $choice, string $to, ?string $name, string $subject, string $html, string $text, array $headers = [], array $tags = []): array
    {
        $driver = self::driverFor($choice);
        $fromEmail = setting('marketing.from_email') ?: null;
        $fromName = t(setting('marketing.from_name')) ?: null;
        $replyTo = setting('marketing.reply_to');
        $provider = $driver === 'php' ? 'php' : 'smtp';

        try {
            ProviderChainTransport::$lastProvider = null;
            $sent = Mail::mailer(MailSetup::mailerFor($driver))->html($html, function ($m) use ($to, $name, $subject, $text, $headers, $tags, $fromEmail, $fromName, $replyTo) {
                $m->to($to, $name)->subject($subject);
                if ($fromEmail || $fromName) {
                    $m->from($fromEmail ?: config('mail.from.address'), $fromName ?: config('mail.from.name'));
                }
                if ($replyTo) {
                    $m->replyTo($replyTo);
                }
                $m->getSymfonyMessage()->text($text);
                foreach ($headers as $k => $v) {
                    $m->getHeaders()->addTextHeader($k, $v);
                }
                if ($tags) {
                    $m->getHeaders()->addTextHeader('X-Tags', implode(',', $tags));
                }
            });
            if ($driver === 'providers') {
                $provider = ProviderChainTransport::$lastProvider ?? 'providers';
            }

            return ['ok' => true, 'id' => $sent?->getMessageId(), 'error' => null, 'provider' => $provider];
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'error' => mb_substr($e->getMessage(), 0, 290), 'provider' => $driver === 'providers' ? 'providers' : $provider];
        }
    }
}
