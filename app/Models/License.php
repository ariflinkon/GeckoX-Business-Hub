<?php

namespace App\Models;

use App\Services\OnlineTools;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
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

    /** The customer bought a subscription, not a license: also true for its free trial (the product decides). */
    public function soldAsSubscription(): bool
    {
        return $this->product?->isSubscription()
            ?? ($this->isSubscription() || in_array($this->category, ['cloud', 'self_hosted'], true) || OnlineTools::is($this->product_code));
    }

    /** What names it in a sentence: the license ID, or for a subscription its package. */
    public function label(): string
    {
        return (string) ($this->soldAsSubscription() ? ($this->plan_name ?: $this->product_name ?: $this->product_code) : $this->license_id);
    }

    /** Its page in the customer portal. */
    public function portalUrl(): string
    {
        return route($this->soldAsSubscription() ? 'portal.subscription' : 'portal.license', $this->license_id);
    }

    /** Fixed-period licenses and subscriptions can be renewed from the portal. */
    public function renewable(): bool
    {
        return in_array($this->type, ['term', 'subscription'], true) && ! in_array($this->status, ['revoked'], true);
    }

    /**
     * Website plans that can renew or extend this license: every paid plan of the same product that buys a length of time
     * (3, 6, 8, 12, 24 months…). Subscriptions only take plans of the same panel plan; fixed-period licenses take the
     * fixed-period plans. Sorted by length, so the customer can pick how long to add.
     */
    public function renewPlans(): Collection
    {
        if (! $this->renewable()) {
            return collect();
        }

        return Plan::query()->with('product')->where('is_active', true)->where('is_trial', false)->where('price_bdt', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('license_product_code', $this->product_code))
            ->orderBy('sort')->get()
            ->filter(fn (Plan $p) => $this->canBeExtendedBy($p))
            ->sortBy(fn (Plan $p) => $p->termMonths())->values();
    }

    /** Whether buying this plan can add its time onto this license. */
    public function canBeExtendedBy(Plan $plan): bool
    {
        if (! $this->renewable() || $plan->is_trial || $plan->termMonths() === null || $plan->product?->license_product_code !== $this->product_code) {
            return false;
        }
        $subscriptionPlan = $plan->license_plan ?: (str_starts_with((string) $plan->license_plan_code, 'plan:') ? explode(':', (string) $plan->license_plan_code)[1] ?? null : null);
        if ($this->isSubscription()) {
            return $subscriptionPlan !== null ? $subscriptionPlan === $this->plan_code : $plan->product?->license_kind === 'subscription';
        }

        return $subscriptionPlan === null && $plan->product?->license_kind !== 'subscription';
    }

    /** The customer can use it now, with or without days of grace. */
    public function scopeRunning($q)
    {
        return $q->whereNotIn('status', ['suspended', 'revoked', 'converted', 'expired'])
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now())->orWhere('grace_until', '>', now()));
    }

    public function isTrial(): bool
    {
        return $this->type === 'trial';
    }

    /** A trial that can still be turned into a paid license from the portal. */
    public function upgradeable(): bool
    {
        return $this->isTrial() && ! in_array($this->status, ['converted', 'revoked'], true);
    }

    /** Paid plans of the same product a trial can be upgraded to (the license server converts the trial). */
    public function upgradePlans(): Collection
    {
        if (! $this->upgradeable()) {
            return collect();
        }

        return Plan::query()->with('product')->where('is_active', true)->where('is_trial', false)->where('price_bdt', '>', 0)
            ->whereHas('product', fn ($q) => $q->where('license_product_code', $this->product_code)->where('is_active', true))
            ->orderBy('sort')->get();
    }

    /** The plan a one-click renewal uses: the same length as the license has now, else the shortest one offered. */
    public function bestRenewPlan(): ?Plan
    {
        $plans = $this->renewPlans();

        return $plans->first(fn (Plan $p) => $this->term_months && $p->termMonths() === (int) $this->term_months)
            ?? $plans->first(fn (Plan $p) => $this->plan_code && $p->license_plan === $this->plan_code)
            ?? $plans->first();
    }

    /**
     * One-click link for reminders (e-mail, SMS, WhatsApp): signs the customer in and opens checkout for the renewal
     * (or, for a trial, the upgrade), priced with their own custom price when they have one. Valid 30 days.
     */
    public function quickRenewUrl(int $days = 30): ?string
    {
        $user = $this->user;
        if (! $user || $user->isStaff()) {
            return $this->portalUrl().'#renew';
        }

        return URL::temporarySignedRoute('renew.quick', now()->addDays($days), ['license' => $this->license_id, 'h' => $user->magicHash()]);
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
