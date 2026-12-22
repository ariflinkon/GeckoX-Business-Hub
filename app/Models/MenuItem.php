<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    use HasTranslations;

    protected array $translatable = ['label', 'description', 'group', 'badge', 'meta', 'niche']; // meta and niche: set only on catalog-made items (e.g. "Cloud or self-hosted", "Engineering")

    protected $guarded = ['id'];

    protected $casts = [
        'new_tab' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent()
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(MenuItem::class, 'parent_id')->where('is_active', true)->orderBy('sort');
    }

    public function href(): string
    {
        return str_starts_with($this->url, 'http') || str_starts_with($this->url, '#') || str_starts_with($this->url, 'mailto:') || str_starts_with($this->url, 'tel:')
            ? $this->url
            : url($this->url);
    }
}
