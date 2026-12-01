<?php

namespace App\Models;

use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** A server-side conversion call and what the ad platform answered (see App\Services\Tracking). */
class TrackingEvent extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    public const PLATFORMS = ['meta' => 'Meta', 'tiktok' => 'TikTok', 'ga4' => 'Google Analytics'];

    protected $guarded = ['id'];

    protected $casts = ['value' => 'decimal:2'];

    public function subject()
    {
        return $this->morphTo();
    }

    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(60));
    }
}
