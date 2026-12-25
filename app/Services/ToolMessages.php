<?php

namespace App\Services;

use App\Mail\TemplatedMail;
use App\Models\BusinessProfile;
use App\Models\License;
use App\Models\SmsDevice;
use App\Models\ToolMessage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends messages for the customers of an online tool: SMS and WhatsApp through the website's own phones and numbers, e-mail
 * through its mail service. The phones are shared with order and renewal notices, so there is a limit per licence and one for
 * the whole tool. The same id is never sent twice. See docs/online-tools.md.
 */
class ToolMessages
{
    public const CHANNELS = ['sms', 'whatsapp', 'email'];

    public const MOST = 50;

    /** Starting values. Admin → Catalog → Products → the tool → Settings changes them (settings group "tools"). */
    public const PER_LICENSE = 100;

    public const EMAILS_PER_TOOL = 300;

    private const MAIL_ATTEMPTS = 3;

    public function __construct(protected SmsGateway $gateway) {}

    /** The running licence of this customer for this tool, or null. */
    public function license(string $tool, User $user, string $license): ?License
    {
        $found = License::query()->where(['user_id' => $user->id, 'product_code' => $tool, 'license_id' => $license])->first();

        return $found !== null && in_array($found->state(), ['active', 'expiring', 'grace'], true) ? $found : null;
    }

    public static function perLicense(): int
    {
        return max(0, (int) setting('tools.messages_per_license', self::PER_LICENSE));
    }

    /** Half of what the active senders of a channel may send in a day, unless an administrator chose a number. */
    public static function perTool(string $channel): int
    {
        $chosen = setting("tools.{$channel}_per_tool");
        if ($chosen !== null) {
            return max(0, (int) $chosen);
        }

        return $channel === 'email' ? self::EMAILS_PER_TOOL : intdiv((int) SmsDevice::query()->where('is_active', true)
            ->where(fn ($q) => $q->where('channel', $channel)->when($channel === 'sms', fn ($q) => $q->orWhereNull('channel')))->sum('per_day'), 2);
    }

    /**
     * @param  list<array{id: string, channel: string, to: string, subject?: string|null, body: string, code?: bool|null}>  $messages
     * @return list<array{id: string, state: string, reason: ?string}>
     */
    public function send(string $tool, User $user, License $license, array $messages): array
    {
        // One at a time per tool, so two calls together cannot pass a limit.
        return Cache::lock("tool-messages:$tool", 30)->block(10, fn (): array => array_map(fn (array $one): array => $this->one($tool, $user, $license, $one), $messages));
    }

    /**
     * @param  list<string>  $ids
     * @return list<array{id: string, state: string, reason: ?string}>
     */
    public function states(string $tool, User $user, array $ids): array
    {
        return ToolMessage::query()->with('sms')->where(['product_code' => $tool, 'user_id' => $user->id])->whereIn('message_id', $ids)->get()
            ->map(fn (ToolMessage $row): array => $this->answer($row))->values()->all();
    }

    /** E-mails wait for the minute cron. Safe to run twice: a row is taken before it is sent. */
    public function sendMail(int $seconds = 35): int
    {
        $until = microtime(true) + $seconds;
        $sent = 0;
        // A run that was cut off after taking a row may have sent it, so it is not sent again.
        ToolMessage::query()->where(['channel' => 'email', 'state' => 'sending'])->where('updated_at', '<', now()->subMinutes(10))->update(['state' => 'failed', 'reason' => 'UNCERTAIN', 'mail' => null]);
        foreach (ToolMessage::query()->where(['channel' => 'email', 'state' => 'queued'])->orderBy('id')->limit(100)->get() as $row) {
            if (microtime(true) > $until) {
                break;
            }
            if (ToolMessage::query()->whereKey($row->id)->where('state', 'queued')->update(['state' => 'sending', 'attempts' => $row->attempts + 1, 'updated_at' => now()]) === 0) {
                continue;
            }
            $mail = $row->refresh()->mail;
            try {
                $letter = new TemplatedMail(['subject' => $mail['subject'], 'html' => '<div style="font-family:sans-serif;font-size:16px;line-height:1.6">'.nl2br(e($mail['body'])).'</div>', 'text' => $mail['body']]);
                if (isset($mail['name'])) {
                    $letter->from(config('mail.from.address'), $mail['name'])->replyTo($mail['reply_to'], $mail['name']);
                }
                Mail::to($mail['to'])->send($letter);
                $row->forceFill(['state' => 'sent', 'mail' => null])->save();
                $sent++;
            } catch (Throwable $e) {
                Log::warning('A message of an online tool was not mailed: '.$e::class);
                $last = $row->attempts >= self::MAIL_ATTEMPTS;
                $row->forceFill(['state' => $last ? 'failed' : 'queued', 'reason' => $last ? 'MAIL' : null, 'mail' => $last ? null : $mail])->save();
            }
        }

        return $sent;
    }

    /**
     * @param  array{id: string, channel: string, to: string, subject?: string|null, body: string, code?: bool|null}  $one
     * @return array{id: string, state: string, reason: ?string}
     */
    protected function one(string $tool, User $user, License $license, array $one): array
    {
        $id = strtolower($one['id']);
        $row = ToolMessage::query()->with('sms')->firstOrNew(['product_code' => $tool, 'message_id' => $id]);
        if ($row->exists && $row->user_id !== $user->id) {
            return ['id' => $id, 'state' => 'refused', 'reason' => 'ID_TAKEN'];
        }
        // What was refused never went out, so it may be asked for again.
        if ($row->exists && $row->state !== 'refused') {
            return $this->answer($row);
        }
        $channel = $one['channel'];
        $row->forceFill(['user_id' => $user->id, 'license_id' => $license->license_id, 'channel' => $channel, 'created_at' => now(), 'state' => 'queued', 'reason' => null]);
        $reason = $this->refusal($tool, $license, $one);
        if ($reason === null && $channel === 'email') {
            $row->mail = ['to' => $one['to'], 'subject' => Str::limit(trim((string) ($one['subject'] ?? '')) ?: Str::limit($one['body'], 60), 150, ''), 'body' => $one['body']] + $this->letterhead($tool, $user);
        } elseif ($reason === null) {
            // A one-time code goes first, and is of no use to anybody after a few minutes.
            $code = ($one['code'] ?? false) ? ['priority' => 1, 'expires_at' => now()->addMinutes(10)] : [];
            $sms = $this->gateway->queue($one['to'], $one['body'], 'transactional', ['channel' => $channel, 'user' => $user] + $code);
            $sms === null ? $reason = 'NOT_ACCEPTED' : $row->sms_message_id = $sms->id;
        }
        if ($reason !== null) {
            $row->forceFill(['state' => 'refused', 'reason' => $reason]);
        }
        $row->save();

        return $this->answer($row->unsetRelation('sms')->load('sms'));
    }

    /**
     * An e-mail of a tool that prints the letterhead carries the name of that business, and an answer goes there.
     *
     * @return array{}|array{name: string, reply_to: string}
     */
    protected function letterhead(string $tool, User $user): array
    {
        if (! config("tools.$tool.branding")) {
            return [];
        }
        $profile = BusinessProfile::of($user);

        return ['name' => $profile->name ?? $user->company ?? $user->name, 'reply_to' => $profile->email ?? $user->email];
    }

    /** @param array{id: string, channel: string, to: string, body: string, code?: bool|null} $one */
    protected function refusal(string $tool, License $license, array $one): ?string
    {
        $channel = $one['channel'];
        $today = fn () => ToolMessage::query()->where('product_code', $tool)->where('state', '!=', 'refused')->where('created_at', '>=', now()->startOfDay());

        return match (true) {
            // A tool may only be allowed some channels (config/tools.php).
            is_array($allowed = config("tools.$tool.messages")) && ! in_array($channel, $allowed, true) => 'CHANNEL_OFF',
            ($closed = ToolChannels::refusal($tool, $license, $channel)) !== null => $closed,
            $channel === 'email' && filter_var($one['to'], FILTER_VALIDATE_EMAIL) === false => 'BAD_ADDRESS',
            $channel !== 'email' && SmsGateway::normalize($one['to']) === null => 'BAD_ADDRESS',
            $channel !== 'email' && ! $this->gateway->enabled($channel) => 'CHANNEL_OFF',
            // Somebody who replied STOP still gets a code they asked for themselves.
            $channel !== 'email' && ! ($one['code'] ?? false) && $this->gateway->isOptedOut($one['to']) => 'OPTED_OUT',
            $today()->where('license_id', $license->license_id)->count() >= self::perLicense() => 'LICENSE_LIMIT',
            $today()->where('channel', $channel)->count() >= self::perTool($channel) => 'TOOL_LIMIT',
            default => null,
        };
    }

    /** @return array{id: string, state: string, reason: ?string} */
    protected function answer(ToolMessage $row): array
    {
        [$state, $reason] = [$row->state === 'sending' ? 'queued' : $row->state, $row->reason];
        if ($state === 'queued' && $row->channel !== 'email') {
            $state = match ($row->sms?->status) {
                'sent' => 'sent', 'delivered' => 'delivered', 'failed', 'cancelled', null => 'failed', default => 'queued'
            };
            $reason = $state === 'failed' ? match (true) {
                $row->sms === null => 'REMOVED', $row->sms->error === 'NOT_ON_WHATSAPP' => 'NOT_ON_WHATSAPP', default => 'NOT_SENT'
            } : null;
        }

        return ['id' => $row->message_id, 'state' => $state, 'reason' => $reason];
    }
}
