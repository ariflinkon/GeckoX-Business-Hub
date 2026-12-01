<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StoreApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * One click from the License Panel admin back to this admin (the reverse of LicenseServerController).
 *
 * GET /license-sso?k=KEY_ID&e=EMAIL&to=PATH&t=TS&n=NONCE&s=SIG
 * s = hex HMAC-SHA256(Store API secret, "site-sso\n" + e + "\n" + to + "\n" + t + "\n" + n)
 * Signed with the same Store API key the website uses (the panel holds it too), valid 60 seconds, usable once.
 * The "site-sso" prefix keeps a link for one direction from ever working in the other.
 * Only a staff account with the same e-mail is signed in; customers and unknown e-mails are refused.
 */
class LicensePanelSignInController extends Controller
{
    public function __invoke(Request $request, StoreApi $api)
    {
        $panel = '/'.trim((string) config('geckox.admin_path', 'panel'), '/');
        $refuse = function (string $why) use ($request) {
            Log::warning('license-sso refused', ['why' => $why, 'ip' => $request->ip()]);

            return redirect()->route('login')->with('status', __('site.mail.license_sso_refused'));
        };

        if (! setting('license.sso_in_enabled', true) || ! $api->configured()) {
            return $refuse('off');
        }
        $email = strtolower(trim((string) $request->query('e')));
        $to = (string) $request->query('to', $panel);
        $ts = (string) $request->query('t');
        $nonce = (string) $request->query('n');
        $sig = strtolower((string) $request->query('s'));
        if (! hash_equals((string) $api->keyId(), (string) $request->query('k')) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! preg_match('/^[A-Za-z0-9_-]{16,48}$/', $nonce) || ! preg_match('/^[0-9a-f]{64}$/', $sig) || ! ctype_digit($ts) || strlen($to) > 200) {
            return $refuse('malformed');
        }
        if (abs(time() - (int) $ts) > 60) {
            return $refuse('expired');
        }
        $expected = hash_hmac('sha256', "site-sso\n".$email."\n".$to."\n".$ts."\n".$nonce, (string) $api->secret());
        if (! hash_equals($expected, $sig)) {
            return $refuse('bad signature');
        }
        if (! Cache::add('license-sso:'.$nonce, 1, 600)) {
            return $refuse('replay');
        }
        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        if (! $user?->isStaff()) {
            return $refuse('no staff account');
        }

        // Only pages inside this admin.
        if (! preg_match('#^'.preg_quote($panel, '#').'(/[A-Za-z0-9/_\-]*)?$#', $to)) {
            $to = $panel;
        }
        Auth::login($user);
        $request->session()->regenerate();
        Log::info('license-sso signed in', ['user' => $user->id, 'ip' => $request->ip()]);

        return redirect($to)->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }
}
