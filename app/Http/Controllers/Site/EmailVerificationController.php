<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mail\AccountMail;
use App\Services\ToolFace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * E-mail verification on sign-up (modeled on the Shebafile store), used when Outreach → Channel Settings → Email →
 * "Require e-mail verification" is on. The link in the e-mail confirms the address and signs the customer in.
 */
class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        $user = $request->user();
        if (! AccountMail::verificationRequired($user)) {
            return redirect()->route('account.dashboard');
        }

        return view('site.auth.verify', ['email' => $user->email]);
    }

    public function verify(Request $request, int $id, string $hash)
    {
        $user = User::find($id);
        if (! $user || ! $request->hasValidSignature() || ! hash_equals(sha1(strtolower($user->email)), $hash)) {
            return redirect()->route(Auth::check() ? 'verification.notice' : 'login')->with('status', __('site.account.verify_bad'));
        }
        if ($user->isStaff()) {
            return redirect()->route('login');
        }
        app(ToolFace::class)->resume();
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            AccountMail::welcome($user);
        }
        if (Auth::id() !== $user->id) {
            Auth::login($user, true);
            $request->session()->regenerate();
        } else {
            Auth::setUser($user); // the verified copy
        }

        return redirect()->intended(route('account.dashboard'))->with('status', __('site.account.verified'));
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        if (! AccountMail::verificationRequired($user)) {
            return redirect()->route('account.dashboard');
        }
        AccountMail::verification($user);

        return back()->with('status', __('site.account.verify_sent'));
    }
}
