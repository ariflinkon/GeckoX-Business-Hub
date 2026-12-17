<?php

namespace App\Http\Middleware;

use App\Services\Mail\AccountMail;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Like Laravel's `verified`, but only when Outreach → Channel Settings → Email requires verification (and never for staff). */
class EnsureEmailIsVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->routeIs('logout', 'verification.*') && AccountMail::verificationRequired($request->user())) {
            return $request->expectsJson()
                ? abort(403, 'Your e-mail address is not verified.')
                : redirect()->guest(route('verification.notice'));
        }

        return $next($request);
    }
}
