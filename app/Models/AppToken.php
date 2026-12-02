<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A phone with the GeckoX app, connected by an admin: orders, reports, campaign reports, approve and create orders. */
class AppToken extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'pairing_code_hash'];

    protected $casts = ['pairing_expires_at' => 'datetime', 'last_used_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isPaired(): bool
    {
        return $this->token_hash !== null;
    }

    /** A new waiting connection for this admin with a one-time code (shown once as QR + text). */
    public static function startPairing(User $user): array
    {
        // Codes start with "A" so the app (and a person typing it) can tell them from SMS phone codes.
        $code = 'A'.strtoupper(Str::random(3).'-'.Str::random(4));
        $code = 'A'.strtr(substr($code, 1), ['0' => '8', 'O' => 'P', '1' => '7', 'I' => 'J', 'L' => 'M']);
        // Old codes of this admin that were never used are dropped.
        static::where('user_id', $user->id)->whereNull('token_hash')->delete();
        $row = static::create([
            'user_id' => $user->id,
            'pairing_code_hash' => SmsDevice::hashToken(SmsDevice::normalizeCode($code)),
            'pairing_expires_at' => now()->addMinutes(max(1, (int) setting('sms.pairing_minutes', 15))),
        ]);

        return [$row, $code];
    }
}
