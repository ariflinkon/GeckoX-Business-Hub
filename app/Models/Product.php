<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Services\OnlineTools;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'tagline', 'description', 'seo', 'download_note'];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'faqs' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'license_snapshot' => 'array',
        'landing' => 'array',
        'download_note' => 'array',
        'license_synced_at' => 'datetime',
    ];

    /** Where a cloud product runs: on GeckoX's cloud, on the customer's server, or either. */
    public const HOSTING = ['cloud' => 'GeckoX cloud', 'self_hosted' => 'Self-hosted (customer\'s server)', 'both' => 'Cloud or self-hosted'];

    /** What a product installed on the customer's own device runs on, by category. */
    public const PLATFORMS = [
        'desktop' => ['windows' => 'Windows PC', 'mac' => 'Mac', 'windows_mac' => 'Windows and Mac'],
        'mobile' => ['android' => 'Android', 'ios' => 'iPhone', 'android_ios' => 'Android and iPhone'],
        'excel' => ['excel_windows' => 'Excel on Windows', 'excel_any' => 'Excel on Windows and Mac'],
    ];

    /** The "Where it runs" choices that make sense for a category: servers for cloud software, devices for the rest. */
    public static function hostingOptions(?string $categorySlug): array
    {
        return self::PLATFORMS[$categorySlug] ?? self::HOSTING;
    }

    /** Every value "Where it runs" can hold (cloud and device), for imports and checks. */
    public static function allHosting(): array
    {
        return array_merge(self::HOSTING, ...array_values(self::PLATFORMS));
    }

    protected static function booted(): void
    {
        // The Products mega menu and search are built from this table.
        static::saved(fn () => Menu::flush());
        static::deleted(fn () => Menu::flush());
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function niche()
    {
        return $this->belongsTo(ProductNiche::class, 'product_niche_id');
    }

    public function plans()
    {
        return $this->hasMany(Plan::class)->orderBy('sort');
    }

    public function enquiryUrl(?string $package = null): string
    {
        return url('/get-a-quote').'?service='.rawurlencode($this->tr('name').($package ? " ($package)" : '')).'&opening=1';
    }

    /** The free trial of an online tool: its order page, or the packages when there is none. A block on a sales page links to it as #trial. */
    public function trialUrl(): string
    {
        $trial = OnlineTools::is($this->license_product_code) ? $this->activePlans->firstWhere('is_trial', true) : null;

        return $trial ? route('checkout.show', $trial) : '#pricing';
    }

    /** The lowest price for one month, as the visitor sees it. */
    public function monthlyFrom(): ?string
    {
        $plan = $this->activePlans->where('is_trial', false)->where('billing_period', 'monthly')->where('price_bdt', '>', 0)->sortBy(fn ($p) => (float) $p->price_bdt)->first();
        $price = $plan?->priceFor();

        return $price ? money($price['amount'], $price['currency']) : null;
    }

    public function activePlans()
    {
        return $this->plans()->where('is_active', true);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    /** Products shown under one header menu and its page: 'tools', or 'products' for everything else (also without a category). */
    public function scopeInMenu($q, string $menu)
    {
        return $menu === 'products'
            ? $q->whereDoesntHave('category', fn ($c) => $c->where('menu', '!=', 'products'))
            : $q->whereHas('category', fn ($c) => $c->where('menu', $menu));
    }

    /** Product pages live at the top level: geckox.net/<slug> (old /products/<slug> links redirect there). */
    public function url(): string
    {
        return route('page', $this->slug);
    }

    /** Sold with a key from the license server (otherwise delivered by download only). */
    public function sellsLicense(): bool
    {
        return $this->type === 'saas' && $this->delivery !== 'download';
    }

    /**
     * Sold as a subscription, so its customers never read "license" (App\Support\Wording). Chosen per product in
     * Admin → Products → License server → License kind; without a choice its category decides.
     */
    public function isSubscription(): bool
    {
        return $this->type === 'saas' && ($this->license_kind !== null
            ? $this->license_kind === 'subscription'
            : OnlineTools::is($this->license_product_code) || in_array($this->category?->slug, ['cloud', 'tools'], true));
    }

    public function startingPlan(): ?Plan
    {
        return $this->activePlans->sortBy('price_bdt')->first();
    }
}
