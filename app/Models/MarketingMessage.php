<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One campaign or automation message to one contact, with its open, click and unsubscribe. */
class MarketingMessage extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'queued'];

    protected $casts = ['sent_at' => 'datetime', 'opened_at' => 'datetime', 'clicked_at' => 'datetime', 'unsubscribed_at' => 'datetime'];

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

    public function unsubscribeUrl(): string
    {
        return route('marketing.unsubscribe', $this->token);
    }
}
