<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'excerpt', 'body', 'price_note', 'seo'];

    protected $guarded = ['id'];

    protected $casts = [
        'features' => 'array',
        'deliverables' => 'array',
        'faqs' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'starting_price' => 'decimal:2',
    ];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    /** Package product whose plans can be bought directly from this service's page. */
    public function package()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function url(): string
    {
        return route('services.show', $this->slug);
    }
}
