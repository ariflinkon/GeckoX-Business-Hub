<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'payment_payload' => 'array',
        'license_payload' => 'array',
        'utm' => 'array',
        'tracking' => 'array',
        'paid_at' => 'datetime',
        'license_expires_at' => 'datetime',
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'is_deposit' => 'boolean',
        'license_key' => \App\Casts\EncryptedOrPlain::class,
    ];

    public function licenses() { return $this->hasMany(License::class); }

    public function user() { return $this->belongsTo(User::class); }

    public function product() { return $this->belongsTo(Product::class); }

    public function plan() { return $this->belongsTo(Plan::class); }

    public function quote() { return $this->belongsTo(Quote::class); }

    public function isPaid(): bool { return $this->payment_status === 'paid'; }

    public static function generateNumber(): string
    {
        do {
            $number = 'GX'.now()->format('ymd').strtoupper(\Illuminate\Support\Str::random(5));
        } while (static::where('number', $number)->exists());

        return $number;
    }

    public function statusUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('orders.show', ['order' => $this->number]);
    }

    public function invoiceUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('orders.invoice', ['order' => $this->number]);
    }
}
