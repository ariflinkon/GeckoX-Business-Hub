<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Quote extends Model
{
    public const STATUSES = [
        'draft' => 'Draft', 'sent' => 'Sent', 'viewed' => 'Opened', 'accepted' => 'Accepted', 'declined' => 'Declined', 'expired' => 'Expired',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'items' => 'array',
        'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'tax_percent' => 'decimal:2', 'tax' => 'decimal:2', 'total' => 'decimal:2',
        'valid_until' => 'date',
        'sent_at' => 'datetime', 'viewed_at' => 'datetime', 'accepted_at' => 'datetime', 'declined_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'draft', 'currency' => 'BDT', 'locale' => 'bn', 'discount' => 0, 'tax_percent' => 0];

    protected static function booted(): void
    {
        static::creating(function (Quote $q) {
            $q->token ??= Str::random(40);
            $q->number ??= static::nextNumber();
        });
        static::saving(fn (Quote $q) => $q->calculate());
    }

    public static function nextNumber(): string
    {
        $prefix = 'Q-'.now()->format('ym').'-';
        $last = static::where('number', 'like', $prefix.'%')->orderByDesc('id')->value('number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 3, '0', STR_PAD_LEFT);
    }

    public function calculate(): void
    {
        $subtotal = collect($this->items ?? [])->sum(fn ($i) => max(0, (float) ($i['qty'] ?? 1)) * max(0, (float) ($i['price'] ?? 0)));
        $discount = min((float) $this->discount, $subtotal);
        $tax = round(($subtotal - $discount) * (float) $this->tax_percent / 100, 2);
        $this->subtotal = round($subtotal, 2);
        $this->tax = $tax;
        $this->total = round($subtotal - $discount + $tax, 2);
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function url(): string
    {
        return route('quotes.show', $this->token);
    }

    public function isExpired(): bool
    {
        return $this->valid_until !== null && $this->valid_until->endOfDay()->isPast() && ! in_array($this->status, ['accepted', 'declined'], true);
    }

    /** Can the customer still say yes? */
    public function isOpen(): bool
    {
        return in_array($this->status, ['sent', 'viewed'], true) && ! $this->isExpired();
    }

    public function paid(): float
    {
        return (float) $this->orders()->where('payment_status', 'paid')->sum('amount');
    }

    /** What the customer should pay next: the deposit first (if any), then the rest. */
    public function nextPayment(): float
    {
        $paid = $this->paid();
        $left = round((float) $this->total - $paid, 2);
        if ($left <= 0) {
            return 0.0;
        }
        if ($paid <= 0 && $this->deposit_percent && $this->deposit_percent < 100) {
            return round((float) $this->total * $this->deposit_percent / 100, 2);
        }

        return $left;
    }

    public static function statusColor(?string $s): string
    {
        return match ($s) {
            'sent' => 'info', 'viewed' => 'violet', 'accepted' => 'success', 'declined' => 'danger', 'expired' => 'warning', default => 'gray'
        };
    }
}
