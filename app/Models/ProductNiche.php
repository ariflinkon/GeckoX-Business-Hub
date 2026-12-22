<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Model;

/**
 * The trade a product is made for (Engineering, Medical, Shops…). A category says how it is delivered (Cloud, Excel…), a niche
 * says who it is for. The niches are the headings inside each category of the Products mega menu and a filter on /products.
 */
class ProductNiche extends Model
{
    use HasTranslations;

    protected array $translatable = ['name'];

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Menu::flush());
        static::deleted(fn () => Menu::flush());
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }
}
