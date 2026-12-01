<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StoreApi;
use Illuminate\Http\Request;

/**
 * One click from the website admin to the License Panel admin.
 * Sends a short-lived signed link (60 s, one-time nonce); the panel signs in the admin with the same e-mail
 * and still asks for the authenticator code when that admin has two-step sign-in on.
 */
class LicenseServerController extends Controller
{
    public function __invoke(Request $request, StoreApi $api)
    {
        $user = $request->user();
        abort_unless($user?->isStaff(), 403);

        // Only pages inside the panel admin; an optional search term (e.g. a license id) is passed along.
        $next = '/'.ltrim((string) $request->query('to', '/admin'), '/');
        if (! preg_match('#^/admin(/[A-Za-z0-9/_\-]*)?$#', $next)) {
            $next = '/admin';
        }
        $q = (string) $request->query('q', '');
        if ($q !== '' && preg_match('/^[A-Za-z0-9@._\-]{1,80}$/', $q)) {
            $next .= '?q='.rawurlencode($q);
        }

        $url = setting('license.sso_enabled', true) && $api->configured()
            ? $api->ssoUrl($user->email, $next)
            : $api->baseUrl().$next;

        return redirect()->away($url)->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }
}
