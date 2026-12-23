<?php

namespace App\Services\Mail;

use App\Mail\TemplatedMail;
use App\Models\User;
use App\Services\OnlineTools;
use App\Services\ToolFace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Account e-mails, sent at once (not queued): welcome after sign-up, the "confirm your e-mail" link when
 * Outreach → Channel Settings → Email → "Require e-mail verification" is on, and the password reset link.
 */
class AccountMail
{
    public const VERIFY_MINUTES = 60;

    /** Verification applies to customer accounts created after it was switched on; older accounts are left alone. */
    public static function verificationRequired(?User $user = null): bool
    {
        if (! setting('mail.require_verification')) {
            return false;
        }
        if (! $user) {
            return true;
        }
        if ($user->isStaff() || $user->hasVerifiedEmail()) {
            return false;
        }
        $since = setting('mail.require_verification_since');

        return ! $since || ! $user->created_at || $user->created_at->gte(Carbon::parse($since));
    }

    /** A new customer account: the confirmation link when verification is required, otherwise the welcome e-mail. */
    public static function registered(User $user, ?string $locale = null): void
    {
        if ($user->isStaff()) {
            return;
        }
        self::verificationRequired($user) ? self::verification($user, $locale) : self::welcome($user, $locale);
    }

    public static function welcome(User $user, ?string $locale = null): bool
    {
        if (! setting('mail.welcome_email', true)) {
            return false;
        }

        $face = app(ToolFace::class)->current();

        return self::send($user, 'account_welcome', $locale, [
            'portal_url' => $face ? OnlineTools::openUrl($face['code']) : route('account.dashboard'),
            'products_url' => $face ? ToolFace::home($face) : route('products.index'),
        ]);
    }

    public static function verification(User $user, ?string $locale = null): bool
    {
        return self::send($user, 'verify_email', $locale, [
            'verify_url' => self::verifyUrl($user),
            'expire_minutes' => (string) self::VERIFY_MINUTES,
        ]);
    }

    public static function passwordReset(User $user, string $token, ?string $locale = null): bool
    {
        return self::send($user, 'password_reset', $locale, [
            'reset_url' => route('password.reset', ['token' => $token, 'email' => $user->email] + self::tool()),
            'expire_minutes' => (string) config('auth.passwords.'.config('auth.defaults.passwords', 'users').'.expire', 60),
        ]);
    }

    public static function verifyUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(self::VERIFY_MINUTES), ['id' => $user->id, 'hash' => sha1(strtolower($user->email))] + self::tool());
    }

    /** Somebody who signs up or resets a password on the way to a tool with a look of its own stays in that look. @return array{}|array{tool: string} */
    protected static function tool(): array
    {
        $face = app(ToolFace::class)->current();

        return $face === null ? [] : ['tool' => $face['code']];
    }

    protected static function send(User $user, string $key, ?string $locale, array $vars): bool
    {
        $locale = in_array($locale, ['bn', 'en'], true) ? $locale : (app()->getLocale() === 'en' ? 'en' : 'bn');
        try {
            Mail::to($user->email, $user->name)->send(new TemplatedMail(EmailDesign::as(app(ToolFace::class)->current(), fn (): array => EmailTemplates::render($key, $locale, $vars + [
                'full_name' => $user->name, 'customer_email' => $user->email,
            ]))));

            return true;
        } catch (Throwable $e) {
            Log::warning("Account e-mail {$key} failed: ".$e->getMessage());

            return false;
        }
    }
}
