<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'tagline', 'description', 'seo'];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'faqs' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'license_snapshot' => 'array',
        'landing' => 'array',
        'license_synced_at' => 'datetime',
    ];

    public function plans() { return $this->hasMany(Plan::class)->orderBy('sort'); }

    public function activePlans() { return $this->plans()->where('is_active', true); }

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort'); }

    public function url(): string { return route('products.show', $this->slug); }

    public function startingPlan(): ?Plan { return $this->activePlans->sortBy('price_bdt')->first(); }
}
