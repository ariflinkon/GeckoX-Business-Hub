<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

class CareerOpening extends Model
{
    use HasTranslations;

    protected array $translatable = ['title', 'summary', 'description'];

    protected $guarded = ['id'];

    protected $casts = [
        'deadline' => 'date',
        'is_active' => 'boolean',
    ];

    public function applications()
    {
        return $this->hasMany(JobApplication::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->latest();
    }

    public function url(): string
    {
        return route('careers.show', $this->slug);
    }
}
