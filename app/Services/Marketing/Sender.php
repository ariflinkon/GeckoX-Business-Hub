<?php

namespace App\Services\Marketing;

use App\Models\MarketingMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one marketing e-mail through the chosen service: the site's own mail server (Settings → E-mail,
 * kept under Hostinger's per-minute and per-day limits), Brevo or SendLayer. When the main service
 * is at its limit, the fallback takes over; when both are, the message waits for the next run.
 */
class Sender
{
    public const PROVIDERS = ['smtp' => 'Site mail server (Settings → E-mail)', 'brevo' => 'Brevo', 'sendlayer' => 'SendLayer'];

    /** The service that can take one more e-mail right now, or null when all are at their limit. */
    public function available(): ?string
    {
        foreach (array_unique(array_filter([setting('marketing.provider', 'smtp'), setting('marketing.fallback')])) as $p) {
            if ($this->configured($p) && $this->hasRoom($p)) {
                return $p;
            }
        }

        return null;
    }

    public function configured(string $provider): bool
    {
        return match ($provider) {
            'smtp' => true,
            'brevo', 'sendlayer' => (bool) $this->key($provider),
            default => false,
        };
    }

    public function hasRoom(string $provider): bool
    {
        $perMinute = (int) setting("marketing.{$provider}_per_minute", 0);
        $perDay = (int) setting("marketing.{$provider}_per_day", 0);
        $sent = fn ($since) => MarketingMessage::where('provider', $provider)->where('sent_at', '>=', $since)->count();

        return (! $perMinute || $sent(now()->subMinute()) < $perMinute) && (! $perDay || $sent(now()->startOfDay()) < $perDay);
    }

    /** @return array{ok:bool, id:?string, error:?string} */
    public function send(string $provider, string $to, ?string $name, string $subject, string $html, string $text, array $headers = [], array $tags = []): array
    {
        $fromEmail = setting('marketing.from_email') ?: config('mail.from.address');
        $fromName = t(setting('marketing.from_name')) ?: config('mail.from.name');
        $replyTo = setting('marketing.reply_to');

        try {
            return match ($provider) {
                'brevo' => $this->answer(Http::timeout(15)->withHeaders(['api-key' => $this->key('brevo')])->acceptJson()->post('https://api.brevo.com/v3/smtp/email', array_filter([
                    'sender' => ['email' => $fromEmail, 'name' => $fromName],
                    'to' => [array_filter(['email' => $to, 'name' => $name])],
                    'replyTo' => $replyTo ? ['email' => $replyTo] : null,
                    'subject' => $subject, 'htmlContent' => $html, 'textContent' => $text,
                    'headers' => $headers ?: null, 'tags' => $tags ?: null,
                ])), 'messageId'),
                'sendlayer' => $this->answer(Http::timeout(15)->withToken($this->key('sendlayer'))->acceptJson()->post('https://console.sendlayer.com/api/v1/email', array_filter([
                    'From' => ['name' => $fromName, 'email' => $fromEmail],
                    'To' => [array_filter(['name' => $name, 'email' => $to])],
                    'ReplyTo' => $replyTo ? [['email' => $replyTo]] : null,
                    'Subject' => $subject, 'ContentType' => 'HTML', 'HTMLContent' => $html, 'PlainContent' => $text,
                    'Headers' => $headers ?: null, 'Tags' => $tags ?: null,
                ])), 'MessageID'),
                default => $this->smtp($to, $name, $subject, $html, $text, $headers, $fromEmail, $fromName, $replyTo),
            };
        } catch (Throwable $e) {
            return ['ok' => false, 'id' => null, 'error' => mb_substr($e->getMessage(), 0, 290)];
        }
    }

    protected function smtp(string $to, ?string $name, string $subject, string $html, string $text, array $headers, ?string $fromEmail, ?string $fromName, ?string $replyTo): array
    {
        $sent = Mail::html($html, function ($m) use ($to, $name, $subject, $text, $headers, $fromEmail, $fromName, $replyTo) {
            $m->to($to, $name)->subject($subject)->from($fromEmail, $fromName);
            if ($replyTo) {
                $m->replyTo($replyTo);
            }
            $m->getSymfonyMessage()->text($text);
            foreach ($headers as $k => $v) {
                $m->getHeaders()->addTextHeader($k, $v);
            }
        });

        return ['ok' => true, 'id' => $sent?->getMessageId(), 'error' => null];
    }

    protected function answer($response, string $idField): array
    {
        return $response->successful()
            ? ['ok' => true, 'id' => (string) $response->json($idField), 'error' => null]
            : ['ok' => false, 'id' => null, 'error' => mb_substr($response->status().': '.$response->body(), 0, 290)];
    }

    protected function key(string $provider): ?string
    {
        $enc = setting("marketing.{$provider}_key_enc");
        if (! $enc) {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (Throwable) {
            return null;
        }
    }
}
