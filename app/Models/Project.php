<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'industry', 'summary', 'body', 'seo'];

    protected $guarded = ['id'];

    protected $casts = [
        'gallery' => 'array',
        'results' => 'array',
        'tags' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort');
    }

    public function url(): string
    {
        return route('work.show', $this->slug);
    }
}
