<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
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

    public function plans()
    {
        return $this->hasMany(Plan::class)->orderBy('sort');
    }

    public function activePlans()
    {
        return $this->plans()->where('is_active', true);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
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

    public function startingPlan(): ?Plan
    {
        return $this->activePlans->sortBy('price_bdt')->first();
    }
}
