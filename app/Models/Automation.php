<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** A message that goes out by itself when something happens (see App\Services\Marketing\Automations). */
class Automation extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $attributes = ['channel' => 'email', 'delay_days' => 0, 'is_active' => false];

    protected array $translatable = ['subject', 'body', 'sms_text'];

    protected $casts = ['is_active' => 'boolean', 'active_since' => 'datetime'];

    protected static function booted(): void
    {
        // Switching on starts from now: nobody from before gets a late welcome or follow-up.
        static::saving(function (self $a) {
            if ($a->is_active && ($a->isDirty('is_active') || ! $a->active_since)) {
                $a->active_since = now();
            }
        });
    }

    public const TRIGGERS = [
        'welcome' => 'Welcome: after someone joins the newsletter',
        'after_purchase' => 'After a purchase',
        'win_back' => 'Win back: no purchase for a while',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function messages()
    {
        return $this->hasMany(MarketingMessage::class);
    }
}
