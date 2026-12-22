<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Model;

/** Groups software products (Cloud, Desktop, Mobile, Excel…). Drives the Products and Tools mega menus and the filter on /products and /tools. */
class ProductCategory extends Model
{
    use HasTranslations;

    protected array $translatable = ['name', 'description'];

    protected $guarded = ['id'];

    protected $casts = [
        'license_keys' => 'array',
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

    /** The category a license-server product belongs to, from the server's category codes (excel, desktop, android, cloud, self_hosted). */
    public static function forLicenseCategories(array $codes): ?self
    {
        foreach (self::query()->orderBy('sort')->get() as $cat) {
            if (array_intersect($codes, (array) $cat->license_keys)) {
                return $cat;
            }
        }

        return null;
    }
}
