<?php

namespace App\Models;

use App\Casts\EncryptedOrPlain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Order extends Model
{
    use SoftDeletes;   // "Delete" in the admin moves an order to the Deleted tab; "Delete forever" removes it

    protected $guarded = ['id'];

    protected $casts = [
        'payment_payload' => 'array',
        'license_payload' => 'array',
        'utm' => 'array',
        'tracking' => 'array',
        'extra' => 'array',
        'paid_at' => 'datetime',
        'license_expires_at' => 'datetime',
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'balance_due' => 'decimal:2',
        'is_deposit' => 'boolean',
        'license_key' => EncryptedOrPlain::class,
    ];

    public function licenses()
    {
        return $this->hasMany(License::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    protected static function booted(): void
    {
        // Product orders and service orders are listed apart in the admin.
        static::creating(function (Order $order) {
            if ($order->quote_id || ($order->product_id && Product::whereKey($order->product_id)->value('type') === 'package')) {
                $order->kind = 'service';
            }
        });
    }

    public function adminUrl(): string
    {
        return admin_url(($this->isService() ? 'service-orders/' : 'orders/').$this->id.'/edit');
    }

    /** Business name, website and the extra checkout answers, for admin e-mails. */
    public function businessDetails(): array
    {
        return array_filter(['Business' => $this->company, 'Website' => $this->domain] + (array) $this->extra, fn ($v) => $v !== null && $v !== '');
    }

    public function isService(): bool
    {
        return $this->kind === 'service';
    }

    /** Download link for this order: the plan's own link, else the product's. */
    public function downloadUrl(): ?string
    {
        $url = $this->plan?->download_url ?: ($this->product ?? $this->plan?->product)?->download_url;

        if (! $url || ! preg_match('#^https?://#i', $url)) {
            return null;
        }
        // A Drive share link (…/file/d/ID/view) opens a preview; the uc link starts the download straight away.
        if (preg_match('#^https://drive\.google\.com/(?:file/d/|open\?id=)([A-Za-z0-9_-]{10,})#', $url, $m)) {
            return 'https://drive.google.com/uc?export=download&id='.$m[1];
        }

        return $url;
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'GX'.now()->format('ymd').strtoupper(Str::random(5));
        } while (static::where('number', $number)->exists());

        return $number;
    }

    public function statusUrl(): string
    {
        return URL::signedRoute('orders.show', ['order' => $this->number]);
    }

    public function invoiceUrl(): string
    {
        return URL::signedRoute('orders.invoice', ['order' => $this->number]);
    }
}
