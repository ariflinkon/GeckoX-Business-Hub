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
        'cancelled_at' => 'datetime',
        'display_subtotal' => 'decimal:2',
        'display_discount' => 'decimal:2',
        'display_amount' => 'decimal:2',
        'fx_rate' => 'decimal:6',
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

    public function customPrice()
    {
        return $this->belongsTo(CustomerPrice::class, 'custom_price_id');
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

    /** Short link that takes the customer straight to the payment gateway for this unpaid order. */
    public function payUrl(): string
    {
        if (! $this->pay_token) {
            do {
                $token = Str::random(10);
            } while (static::withTrashed()->where('pay_token', $token)->exists());
            $this->forceFill(['pay_token' => $token])->saveQuietly();
        }

        return route('orders.pay', $this->pay_token);
    }

    public function canBePaidOnline(): bool
    {
        return ! $this->isPaid() && $this->payment_status !== 'refunded' && (float) $this->amount > 0 && ! $this->trashed();
    }

    /** Back to the order form for the same plan (keeping the renewal or upgrade), for "Order again" / "Try again". */
    public function reorderUrl(): string
    {
        if ($this->quote) {
            return $this->quote->url().'#pay';
        }
        if (! $this->plan_id) {
            return url('/');
        }

        return route('checkout.show', array_filter(['plan' => $this->plan_id, 'renew_license' => $this->renew_license_id, 'upgrade' => $this->upgrade_license_id]));
    }

    /** The currency the customer saw (Taka, Rupees or dollars); the amount charged is always $this->amount in Taka. */
    public function shownCurrency(): string
    {
        return $this->display_currency ?: ($this->currency ?: 'BDT');
    }

    /** Amount in the customer's currency; $field is amount, subtotal or discount. */
    public function shown(string $field = 'amount'): float
    {
        $display = ['amount' => 'display_amount', 'subtotal' => 'display_subtotal', 'discount' => 'display_discount'][$field] ?? 'display_amount';
        if ($this->display_currency && $this->display_currency !== $this->currency && $this->{$display} !== null) {
            return (float) $this->{$display};
        }

        return (float) $this->{$field};
    }

    public function shownInOtherCurrency(): bool
    {
        return $this->display_currency && $this->display_currency !== ($this->currency ?: 'BDT') && $this->display_amount !== null;
    }

    /**
     * A paid order that should have a license from the license server but has none yet (delivery failed, server down,
     * webhook lost). Admin → Orders lists them under "License missing" with a one-click re-sync.
     */
    public function needsLicense(): bool
    {
        if (! $this->isPaid() || $this->license_key || $this->license_ref || ! $this->plan?->requires_license) {
            return false;
        }
        $product = $this->product ?? $this->plan?->product;

        return ! $product || $product->sellsLicense() || $this->renew_license_id;
    }

    public function scopeLicenseMissing($q)
    {
        return $q->where('payment_status', 'paid')->whereNull('license_ref')->whereNull('license_key')
            ->whereHas('plan', fn ($q) => $q->where('requires_license', true))
            ->where(fn ($q) => $q->whereNotNull('renew_license_id')->orWhereHas('product', fn ($q) => $q->where('type', 'saas')->where(fn ($q) => $q->whereNull('delivery')->orWhere('delivery', '!=', 'download'))));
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
