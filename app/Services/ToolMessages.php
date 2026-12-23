<?php

namespace App\Services;

use App\Mail\ToolMail;
use App\Models\BusinessProfile;
use App\Models\ToolMessage;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Messages of the online tools, through this website's own channels: the SMS and WhatsApp queue, and e-mail. They are service
 * notices, never marketing. Somebody who answered STOP gets none, apart from a code they asked for themselves.
 */
class ToolMessages
{
    public const CHANNELS = ['whatsapp', 'sms', 'email'];

    public function __construct(protected SmsGateway $gateway) {}

    /** @param array{id: string, channel: string, to: string, text: string, subject?: ?string, code?: bool} $data */
    public function send(string $tool, User $user, array $data): ToolMessage
    {
        try {
            $message = ToolMessage::create(['tool' => $tool, 'key' => $data['id'], 'user_id' => $user->id, 'channel' => $data['channel'], 'status' => 'handed']);
        } catch (UniqueConstraintViolationException) {
            // Asked again, because the first answer did not arrive.
            return ToolMessage::where(['tool' => $tool, 'key' => $data['id']])->firstOrFail();
        }

        return $data['channel'] === 'email' ? $this->mail($message, $user, $data) : $this->text($message, $user, $data);
    }

    /** @param array<string, mixed> $data */
    protected function text(ToolMessage $message, User $user, array $data): ToolMessage
    {
        $phone = SmsGateway::normalize($data['to']);
        $code = (bool) ($data['code'] ?? false);
        $error = match (true) {
            $phone === null => 'bad_number',
            ! $this->gateway->enabled($data['channel']) => 'channel_off',
            ! $code && $this->gateway->isOptedOut($phone) => 'opted_out',
            default => null,
        };
        // A code is of no use to anybody after a few minutes.
        $sms = $error !== null ? null : $this->gateway->queue($phone, $data['text'], 'transactional', ['channel' => $data['channel'], 'user' => $user] + ($code ? ['priority' => 1, 'expires_at' => now()->addMinutes(10)] : []));
        $message->update($sms === null ? ['status' => 'failed', 'error' => $error ?? 'channel_off'] : ['sms_message_id' => $sms->id]);

        return $message;
    }

    /** @param array<string, mixed> $data */
    protected function mail(ToolMessage $message, User $user, array $data): ToolMessage
    {
        try {
            $profile = BusinessProfile::of($user);
            Mail::to($data['to'])->send(new ToolMail($data['subject'] ?? $profile->name ?? $user->name, $data['text'], $profile->name ?? $user->company ?? $user->name, $profile->email ?? $user->email));
            $message->update(['status' => 'sent']);
        } catch (Throwable $e) {
            Log::warning("A message of {$message->tool} was not mailed: ".$e::class);
            $message->update(['status' => 'failed', 'error' => 'failed']);
        }

        return $message;
    }
}
