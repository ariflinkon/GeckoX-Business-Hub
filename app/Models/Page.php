<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'seo'];

    protected $guarded = ['id'];

    protected $casts = [
        'blocks' => 'array',
        'is_home' => 'boolean',
    ];

    public function scopePublished($q)
    {
        return $q->where('status', 'published');
    }

    public function url(): string
    {
        return $this->is_home ? url('/') : url('/'.$this->slug);
    }
}
