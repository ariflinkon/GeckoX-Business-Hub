<?php

namespace App\Services;

use App\Models\User;
use App\Services\Mail\AccountMail;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * One-click sign up / sign in with Google or Facebook.
 * App ids and secrets live in Admin → Settings → Sign-in (secrets encrypted) or in .env; nothing is hard-coded.
 * Accounts never need a phone number or an SMS code.
 */
class SocialLogin
{
    public const PROVIDERS = ['google', 'facebook'];

    public static function enabled(string $provider): bool
    {
        return in_array($provider, self::PROVIDERS, true)
            && (bool) setting("auth.{$provider}_enabled", false)
            && self::clientId($provider) && self::secret($provider);
    }

    /** @return list<string> */
    public static function available(): array
    {
        return array_values(array_filter(self::PROVIDERS, fn ($p) => self::enabled($p)));
    }

    public static function clientId(string $provider): ?string
    {
        return config("services.$provider.client_id") ?: (setting("auth.{$provider}_client_id") ?: null);
    }

    public static function secret(string $provider): ?string
    {
        return config("services.$provider.client_secret") ?: StoreApi::decrypt(setting("auth.{$provider}_secret_enc"));
    }

    public static function callbackUrl(string $provider): string
    {
        return route('social.callback', $provider);
    }

    /** Point Socialite at the credentials from the admin before each use. */
    public static function configure(string $provider): void
    {
        config(["services.$provider" => [
            'client_id' => self::clientId($provider),
            'client_secret' => self::secret($provider),
            'redirect' => self::callbackUrl($provider),
        ]]);
    }

    /**
     * Find or create the website account for a Google / Facebook profile.
     * Returns null when the profile has no e-mail (Facebook can hide it): the person then signs up with e-mail.
     */
    public function resolve(string $provider, SocialUser $profile): ?User
    {
        $column = $provider.'_id';
        $id = (string) $profile->getId();
        $email = strtolower(trim((string) $profile->getEmail()));

        $user = User::where($column, $id)->first();
        if (! $user && $email !== '') {
            // Google and Facebook only return e-mails the person has confirmed, so linking to an existing account is safe.
            $user = User::where('email', $email)->first();
        }
        if (! $user) {
            if ($email === '') {
                return null;
            }
            $user = User::create([
                'name' => trim((string) ($profile->getName() ?: Str::before($email, '@'))),
                'email' => $email,
                'password' => Str::password(32),
                'role' => 'customer',
            ]);
        }

        $user->forceFill(array_filter([
            $column => $id,
            'avatar_url' => $user->avatar_url ?: ($profile->getAvatar() ? mb_substr((string) $profile->getAvatar(), 0, 500) : null),
            'email_verified_at' => $user->email_verified_at ?? ($email !== '' && $email === strtolower($user->email) ? now() : null),
        ], fn ($v) => $v !== null))->save();
        if ($user->wasRecentlyCreated) {
            AccountMail::registered($user, app()->getLocale());
        }

        return $user;
    }
}
