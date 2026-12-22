<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One build of an online tool's phone or desktop app. The tool and its apps read the newest published one per platform. */
class AppRelease extends Model
{
    public const PLATFORMS = ['android' => 'Android', 'ios' => 'iOS', 'windows' => 'Windows', 'macos' => 'macOS'];

    protected $guarded = ['id'];

    protected $casts = ['notes' => 'array', 'build' => 'integer', 'min_build' => 'integer', 'size' => 'integer', 'downloads' => 'integer', 'published_at' => 'datetime'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function publisher()
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function fileName(): string
    {
        return $this->product_code.'-'.$this->version.'-'.$this->build.'.'.pathinfo((string) $this->file, PATHINFO_EXTENSION);
    }

    /** What the tool and its apps are told. */
    public function summary(): array
    {
        return [
            'version' => $this->version, 'build' => $this->build, 'min_build' => $this->min_build, 'notes' => ['bn' => $this->notes['bn'] ?? null, 'en' => $this->notes['en'] ?? null],
            'sha256' => $this->sha256, 'size' => $this->size, 'url' => route('app.download', [$this->product_code, $this->platform]), 'published_at' => $this->published_at?->timestamp,
        ];
    }
}
