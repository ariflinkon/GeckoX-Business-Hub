<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/** A customer's license as the License Panel reports it (cached; refreshed by webhooks and portal visits). */
class License extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['key_encrypted'];

    protected $casts = [
        'devices' => 'array',
        'raw' => 'array',
        'activated_at' => 'datetime',
        'expires_at' => 'datetime',
        'grace_until' => 'datetime',
        'issued_at' => 'datetime',
        'synced_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_code', 'license_product_code');
    }

    public function key(): ?string
    {
        try {
            return $this->key_encrypted ? Crypt::decryptString($this->key_encrypted) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function setKey(?string $key): void
    {
        $this->key_encrypted = $key ? Crypt::encryptString($key) : null;
        $this->key_hint = $key ? strtoupper(substr($key, -4)) : $this->key_hint;
    }

    public function isDeviceBased(): bool
    {
        return in_array($this->category, ['excel', 'desktop', 'android'], true);
    }

    public function isSubscription(): bool
    {
        return $this->type === 'subscription';
    }

    /** Fixed-period licenses and subscriptions can be renewed from the portal. */
    public function renewable(): bool
    {
        return in_array($this->type, ['term', 'subscription'], true) && ! in_array($this->status, ['revoked'], true);
    }

    /** Website plans that can renew this license (same product and the same panel plan for subscriptions). */
    public function renewPlans(): Collection
    {
        if (! $this->renewable()) {
            return collect();
        }

        return Plan::query()->where('is_active', true)->where('is_trial', false)->where('price_bdt', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('license_product_code', $this->product_code))
            ->when($this->isSubscription(),
                fn ($q) => $q->where('license_plan', $this->plan_code),
                fn ($q) => $q->where('license_plan_code', 'like', 'term:%'))
            ->orderBy('sort')->get();
    }

    public function daysLeft(): ?int
    {
        return $this->expires_at ? (int) floor(now()->diffInDays($this->expires_at, false)) : null;
    }

    /** active | expiring (≤ 14 days) | grace | expired | suspended | revoked | pending (term not activated yet) */
    public function state(): string
    {
        if (in_array($this->status, ['suspended', 'revoked', 'converted'], true)) {
            return $this->status;
        }
        if ($this->status === 'expired') {
            return $this->grace_until && $this->grace_until->isFuture() ? 'grace' : 'expired';
        }
        if ($this->type === 'term' && ! $this->activated_at) {
            return 'pending';
        }
        $left = $this->daysLeft();
        if ($left !== null && $left < 0) {
            return $this->grace_until && $this->grace_until->isFuture() ? 'grace' : 'expired';
        }

        return $left !== null && $left <= 14 ? 'expiring' : 'active';
    }

    /** Map a Store API license object onto columns. */
    public static function attributesFrom(array $l): array
    {
        $ts = fn ($v) => $v ? Carbon::createFromTimestamp((int) $v) : null;

        return [
            'product_code' => (string) ($l['product'] ?? ''),
            'product_name' => $l['product_name'] ?? null,
            'category' => $l['category'] ?? null,
            'type' => $l['type'] ?? null,
            'period' => $l['period'] ?? null,
            'status' => $l['status'] ?? 'active',
            'key_hint' => isset($l['key_hint']) ? strtoupper((string) $l['key_hint']) : null,
            'max_devices' => $l['max_devices'] ?? null,
            'active_devices' => (int) ($l['active_devices'] ?? 0),
            'activated_at' => $ts($l['activated_at'] ?? null),
            'expires_at' => $ts($l['expires_at'] ?? null),
            'grace_until' => $ts($l['grace_until'] ?? null),
            'term_months' => $l['term_months'] ?? null,
            'plan_code' => $l['plan']['code'] ?? null,
            'plan_name' => $l['plan']['name'] ?? null,
            'hosting' => $l['hosting'] ?? null,
            'download_url' => $l['download_url'] ?? null,
            'issued_at' => $ts($l['created_at'] ?? null),
            'raw' => array_diff_key($l, ['devices' => 1]),
            'synced_at' => now(),
        ] + (array_key_exists('devices', $l) ? ['devices' => $l['devices']] : []);
    }
}
