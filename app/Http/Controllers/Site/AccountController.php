<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mail\AccountMail;
use App\Services\ToolFace;
use App\Support\TrackEvents;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function login()
    {
        return view('site.auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();
        if (! Auth::user()->isStaff()) {
            TrackEvents::signedIn('email');
        }

        return redirect()->intended(Auth::user()->isStaff() ? admin_url() : route('account.dashboard'));
    }

    public function register()
    {
        return view('site.auth.register');
    }

    public function storeRegistration(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|confirmed|min:8|max:100',
        ]);
        $user = User::create($data + ['role' => 'customer']);
        Auth::login($user);
        TrackEvents::registered($user, 'email');
        $request->session()->regenerate();
        // Instant e-mail: the confirmation link when verification is required, otherwise the welcome e-mail.
        AccountMail::registered($user, app()->getLocale());

        return AccountMail::verificationRequired($user) ? redirect()->route('verification.notice') : redirect()->intended(route('account.dashboard'));
    }

    /**
     * One-click sign-in from an order e-mail. The link is signed, lasts a few days and stops working once the
     * password changes. Staff accounts never sign in this way: they use the normal login.
     */
    public function magic(Request $request, User $user)
    {
        $to = in_array($request->query('to'), User::MAGIC_TARGETS, true) ? $request->query('to') : 'account.dashboard';
        if (! $request->hasValidSignature() || ! hash_equals($user->magicHash(), (string) $request->query('h')) || $user->isStaff()) {
            return redirect()->route('login')->with('status', __('site.mail.magic_expired'));
        }
        if (Auth::id() !== $user->id) {
            Auth::login($user, true);
            $request->session()->regenerate();
        }
        // The link arrived by e-mail, so the address is confirmed.
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route($to);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot()
    {
        return view('site.auth.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        return back()->with('status', __('site.account.reset_sent'));
    }

    public function resetForm(Request $request, string $token)
    {
        app(ToolFace::class)->resume();

        return view('site.auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|confirmed|min:8']);
        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
