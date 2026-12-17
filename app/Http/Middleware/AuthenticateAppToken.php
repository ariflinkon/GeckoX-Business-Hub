<?php

namespace App\Http\Middleware;

use App\Models\AppToken;
use App\Models\SmsDevice;
use Closure;
use Illuminate\Http\Request;

/** The GeckoX app sends "Authorization: Bearer gxapp_…"; only its SHA-256 is stored. The admin must still be an admin. */
class AuthenticateAppToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) $request->bearerToken();
        $row = str_starts_with($token, 'gxapp_') ? AppToken::with('user')->where('token_hash', SmsDevice::hashToken($token))->first() : null;
        if (! $row || ! $row->user?->isAdmin()) {
            return response()->json(['ok' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'This phone is disconnected. Connect it again from the admin (Outreach → Channel Settings → SMS → Connect a phone).']], 401);
        }
        if (! $row->last_used_at || $row->last_used_at->lt(now()->subMinute())) {
            $row->forceFill(['last_used_at' => now(), 'last_ip' => $request->ip()])->saveQuietly();
        }
        $request->attributes->set('app_token', $row);
        $request->setUserResolver(fn () => $row->user);

        return $next($request);
    }
}
