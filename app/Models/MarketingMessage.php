<?php

namespace App\Models;

use App\Services\SmsGateway;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One campaign or automation message to one contact, with its open, click and unsubscribe. */
class MarketingMessage extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'queued'];

    protected $casts = ['sent_at' => 'datetime', 'opened_at' => 'datetime', 'clicked_at' => 'datetime', 'unsubscribed_at' => 'datetime', 'purchased_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (self $m) => $m->token ??= Str::random(32));
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function broadcast()
    {
        return $this->belongsTo(Broadcast::class);
    }

    public function automation()
    {
        return $this->belongsTo(Automation::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /** Credits a paid order to the e-mails that person got in the days before it ("bought" in the e-mail report). */
    public static function creditPurchase(Order $order): int
    {
        try {
            $email = strtolower(trim((string) $order->email));
            if ($email === '' && ! $order->user_id) {
                return 0;
            }
            $at = $order->paid_at ?? now();

            return static::query()->where('channel', 'email')
                ->whereNull('purchased_at')->whereNotNull('sent_at')
                ->whereBetween('sent_at', [$at->copy()->subDays(SmsGateway::PURCHASE_WINDOW_DAYS), $at])
                ->whereHas('contact', fn ($q) => $q->where(fn ($w) => $w->when($email !== '', fn ($w) => $w->orWhere('email', $email))
                    ->when($order->user_id, fn ($w) => $w->orWhere('user_id', $order->user_id))))
                ->update(['purchased_at' => $at, 'order_id' => $order->id]);
        } catch (\Throwable $e) {
            report($e);

            return 0;
        }
    }

    public function unsubscribeUrl(): string
    {
        return route('marketing.unsubscribe', $this->token);
    }
}
