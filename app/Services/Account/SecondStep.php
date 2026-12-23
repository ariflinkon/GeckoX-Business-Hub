<?php

namespace App\Services\Account;

use App\Models\User;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * A second step at sign-in for customers who switch it on: a code from an authenticator app, or one of ten codes kept for a
 * lost phone. Whoever has it off signs in exactly as before. It covers every way in (password, Google, Facebook, a link from an
 * e-mail, "remember me"), because it is asked of the session and not of the form.
 */
class SecondStep
{
    public const TRUST_DAYS = 30;

    private const COOKIE = 'gx_known_device';

    public function __construct(private Google2FA $totp) {}

    public function on(User $user): bool
    {
        return $user->two_factor_at !== null;
    }

    /** Whether this visitor still has to give a code. */
    public function due(Request $request): bool
    {
        $user = $request->user();

        return $user !== null && $this->on($user) && $request->session()->get('second_step') !== $this->mark($user) && ! $this->trusted($request, $user);
    }

    // ------------------------------------------------------------------ switching on and off

    /** @return array{secret: string, picture: string} a new secret, kept in the session until a code proves that the app has it */
    public function start(User $user): array
    {
        $secret = Session::get('second_step_secret') ?? $this->totp->generateSecretKey(32);
        Session::put('second_step_secret', $secret);
        $link = $this->totp->getQRCodeUrl((string) t(setting('general.site_name')) ?: 'GeckoX', $user->email, $secret);

        return ['secret' => $secret, 'picture' => (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => true, 'eccLevel' => EccLevel::M, 'addQuietzone' => true])))->render($link)];
    }

    /** @return list<string>|null the codes for a lost phone, shown once; null when the code was wrong */
    public function finish(User $user, string $code): ?array
    {
        $secret = (string) Session::get('second_step_secret');
        $step = $secret === '' ? false : $this->totp->verifyKeyNewer($secret, self::digits($code), 0);
        if ($step === false) {
            return null;
        }
        $codes = array_map(fn () => Str::lower(Str::random(5).'-'.Str::random(5)), range(1, 10));
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_codes' => array_map($this->hash(...), $codes), 'two_factor_at' => now()->startOfSecond(), 'two_factor_step' => $step])->save();
        Session::forget('second_step_secret');
        $this->pass($user);

        return $codes;
    }

    public function off(User $user): void
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_codes' => null, 'two_factor_at' => null, 'two_factor_step' => null])->save();
        Session::forget('second_step');
    }

    // ------------------------------------------------------------------ signing in

    /** A code from the app, or one of the codes for a lost phone. Each works once. */
    public function accept(User $user, string $code): bool
    {
        return DB::transaction(function () use ($user, $code): bool {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $step = $this->totp->verifyKeyNewer((string) $user->two_factor_secret, self::digits($code), (int) $user->two_factor_step);
            if ($step !== false) {
                $user->forceFill(['two_factor_step' => $step])->save();

                return true;
            }
            $hash = $this->hash(Str::lower(trim($code)));
            $left = array_values(array_filter((array) $user->two_factor_codes, fn ($kept) => ! hash_equals((string) $kept, $hash)));
            if (count($left) === count((array) $user->two_factor_codes)) {
                return false;
            }
            $user->forceFill(['two_factor_codes' => $left])->save();

            return true;
        });
    }

    public function pass(User $user, bool $trust = false): void
    {
        Session::put('second_step', $this->mark($user));
        if ($trust) {
            Cookie::queue(Cookie::make(self::COOKIE, $user->id.'|'.now()->addDays(self::TRUST_DAYS)->timestamp.'|'.$this->mark($user), self::TRUST_DAYS * 1440, httpOnly: true));
        }
    }

    private function trusted(Request $request, User $user): bool
    {
        [$id, $until, $mark] = array_pad(explode('|', (string) $request->cookie(self::COOKIE), 3), 3, '');

        return $id === (string) $user->id && (int) $until > time() && hash_equals($this->mark($user), $mark);
    }

    // ------------------------------------------------------------------ other devices

    /** Ends every other session of this account here, "remember me" and known devices included. */
    public function endOthers(Request $request): void
    {
        $user = $request->user();
        $remembered = $request->cookies->has(Auth::guard('web')->getRecallerName());
        $user->forceFill(['remember_token' => Str::random(60), 'sessions_ended_at' => now()->startOfSecond()])->save();
        Auth::guard('web')->login($user, $remembered);
        $this->pass($user);
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        }
    }

    /** Changes with the password, with switching the step off and on, and with signing out other devices. */
    private function mark(User $user): string
    {
        return hash_hmac('sha256', implode('|', [$user->id, $user->two_factor_at?->timestamp, $user->password, $user->sessions_ended_at?->timestamp]), (string) config('app.key'));
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    /** People type Bangla digits and spaces too. */
    private static function digits(string $code): string
    {
        return preg_replace('/\D/', '', strtr($code, array_combine(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'], range(0, 9))));
    }
}
