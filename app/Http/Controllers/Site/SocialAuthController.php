<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\SocialLogin;
use App\Support\TrackEvents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(Request $request, string $provider)
    {
        abort_unless(SocialLogin::enabled($provider), 404);
        // Come back to where the person started (e.g. the checkout), but only on this site.
        $back = (string) $request->query('return', '');
        if ($back !== '' && str_starts_with($back, '/') && ! str_starts_with($back, '//')) {
            session(['url.intended' => url($back)]);
        }
        SocialLogin::configure($provider);
        $driver = Socialite::driver($provider);

        return ($provider === 'facebook' ? $driver->scopes(['email']) : $driver)->redirect();
    }

    public function callback(Request $request, string $provider, SocialLogin $social)
    {
        abort_unless(SocialLogin::enabled($provider), 404);
        if ($request->filled('error')) {         // the person pressed Cancel on Google / Facebook
            return redirect()->route('login')->withErrors(['email' => __('site.account.social_cancelled')]);
        }
        try {
            SocialLogin::configure($provider);
            $profile = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            Log::warning("Social sign-in with $provider failed: ".$e->getMessage());

            return redirect()->route('login')->withErrors(['email' => __('site.account.social_failed', ['provider' => ucfirst($provider)])]);
        }

        $user = $social->resolve($provider, $profile);
        if (! $user) {
            return redirect()->route('register')->withErrors(['email' => __('site.account.social_no_email', ['provider' => ucfirst($provider)])]);
        }
        if ($user->isStaff()) {
            // Staff accounts sign in with their password only.
            return redirect()->route('login')->withErrors(['email' => __('site.account.social_staff')]);
        }

        Auth::login($user, true);
        $request->session()->regenerate();
        $user->wasRecentlyCreated ? TrackEvents::registered($user, $provider) : TrackEvents::signedIn($provider);

        return redirect()->intended(route('account.dashboard'));
    }
}
