<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A checkout someone started but has not paid for yet (see App\Services\CartRecovery). */
class CheckoutCart extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'utm' => 'array',
        'amount' => 'decimal:2',
        'recovered' => 'boolean',
        'last_activity_at' => 'datetime',
        'reminded_at' => 'datetime',
        'clicked_at' => 'datetime',
        'converted_at' => 'datetime',
    ];

    public const STATUSES = ['open' => 'Open', 'converted' => 'Bought', 'lost' => 'Lost', 'stopped' => 'Asked to stop'];

    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->token ??= Str::random(40));
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function recoverUrl(): string
    {
        return route('cart.recover', $this->token);
    }

    public function stopUrl(): string
    {
        return route('cart.stop', $this->token);
    }

    public function contact(): string
    {
        return trim(($this->email ?: '').($this->email && $this->phone ? ' · ' : '').($this->phone ?: ''));
    }
}
