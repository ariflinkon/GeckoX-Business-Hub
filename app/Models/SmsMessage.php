<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SmsMessage extends Model
{
    /** SMS are for promotions and service notices only: never for sign-up or sign-in codes. */
    public const PRIORITY = ['transactional' => 5, 'marketing' => 9];

    protected $guarded = ['id'];

    protected $casts = [
        'send_after' => 'datetime',
        'skip_quiet_hours' => 'boolean',
        'expires_at' => 'datetime',
        'claimed_at' => 'datetime',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'read_at' => 'datetime',
        'purchased_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function device()
    {
        return $this->belongsTo(SmsDevice::class, 'sms_device_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function related()
    {
        return $this->morphTo();
    }

    /** Number of SMS parts: GSM-7 160/153, anything else (e.g. Bangla) 70/67. */
    public static function partsFor(string $body): int
    {
        $unicode = preg_match('/[^\x{0020}-\x{007E}\n\r£¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ¤¡ÄÖÑÜ§¿äöñüà€\[\]{}\\\\^~|]/u', $body) === 1;
        $len = mb_strlen($body);
        [$single, $multi] = $unicode ? [70, 67] : [160, 153];

        return $len <= $single ? 1 : (int) ceil($len / $multi);
    }
}
