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
        'after_purchase' => 'After a purchase / payment (confirmation, onboarding, review request)',
        'win_back' => 'Win back: no purchase for a while',
        'trial_started' => 'Trial started',
        'trial_expiring' => 'Trial ending soon',
        'trial_expired' => 'Trial ended without buying',
        'license_expiring' => 'License or subscription ending soon',
        'license_expired' => 'License or subscription ended',
        'lead_follow_up' => 'Enquiry not answered yet (lead follow-up)',
        'quote_follow_up' => 'Quotation sent, no answer yet',
    ];

    /** Triggers counted in days before an end date (the others: days after). */
    public const DAYS_BEFORE = ['trial_expiring', 'license_expiring'];

    /**
     * The ready-made automation matrix for GeckoX's software and agency business (Automations → Add ready-made),
     * for each channel. Each is created switched off, with its template from Outreach → Templates.
     *
     * @return list<array{name: string, trigger: string, delay_days: int, template: string}>
     */
    public const PRESETS = [
        ['name' => 'After payment: order confirmation', 'trigger' => 'after_purchase', 'delay_days' => 0, 'template' => 'order_completed', 'channels' => ['sms', 'whatsapp']],
        ['name' => 'Renewal reminder: 14 days before', 'trigger' => 'license_expiring', 'delay_days' => 14, 'template' => 'license_expiring'],
        ['name' => 'Renewal reminder: 3 days before', 'trigger' => 'license_expiring', 'delay_days' => 3, 'template' => 'license_expiring'],
        ['name' => 'Trial started: onboarding guide', 'trigger' => 'trial_started', 'delay_days' => 0, 'template' => 'trial_started'],
        ['name' => 'Trial ending in 3 days', 'trigger' => 'trial_expiring', 'delay_days' => 3, 'template' => 'trial_expiring'],
        ['name' => 'Trial ended: win-back offer', 'trigger' => 'trial_expired', 'delay_days' => 1, 'template' => 'trial_expired'],
        ['name' => 'License ends in 7 days', 'trigger' => 'license_expiring', 'delay_days' => 7, 'template' => 'license_expiring_soon'],
        ['name' => 'License ends tomorrow', 'trigger' => 'license_expiring', 'delay_days' => 1, 'template' => 'license_expiring_soon'],
        ['name' => 'License expired: renew', 'trigger' => 'license_expired', 'delay_days' => 1, 'template' => 'license_expired'],
        ['name' => 'After purchase: getting started', 'trigger' => 'after_purchase', 'delay_days' => 1, 'template' => 'onboarding'],
        ['name' => 'After purchase: review request', 'trigger' => 'after_purchase', 'delay_days' => 14, 'template' => 'review_request'],
        ['name' => 'Lead follow-up', 'trigger' => 'lead_follow_up', 'delay_days' => 2, 'template' => 'lead_follow_up'],
        ['name' => 'Quotation follow-up', 'trigger' => 'quote_follow_up', 'delay_days' => 3, 'template' => 'quote_follow_up'],
        ['name' => 'Win back after 120 quiet days', 'trigger' => 'win_back', 'delay_days' => 120, 'template' => 'win_back'],
        ['name' => 'Newsletter welcome', 'trigger' => 'welcome', 'delay_days' => 0, 'template' => 'newsletter_welcome'],
    ];

    /**
     * Service notices rather than marketing: the confirmation right after payment and reminders before a license or
     * trial ends. Their texts skip quiet hours and the marketing footer (people who opted out of offers still get them).
     */
    public function isService(): bool
    {
        return in_array($this->trigger, self::DAYS_BEFORE, true) || ($this->trigger === 'after_purchase' && (int) $this->delay_days === 0);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function messages()
    {
        return $this->hasMany(MarketingMessage::class);
    }
}
