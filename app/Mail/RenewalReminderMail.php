<?php

namespace App\Mail;

use App\Models\License;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailTemplates;
use Illuminate\Support\Str;

/** "Your license ends soon": the text from Outreach → Templates inside the "License renewal reminder" design. */
class RenewalReminderMail extends TemplatedMail
{
    public string $lang;

    public function __construct(public License $license)
    {
        // The language of the customer's last order, Bangla otherwise.
        $this->lang = $license->order?->locale === 'en' ? 'en' : 'bn';
        parent::__construct($this->compose());
    }

    protected function vars(): array
    {
        return [
            '{product}' => $this->license->product_name ?: $this->license->product_code,
            '{license}' => $this->license->license_id,
            '{date}' => $this->license->expires_at?->format('d M Y'),
            '{name}' => Str::words((string) $this->license->user?->name, 1, ''),
        ];
    }

    protected function compose(): array
    {
        $l = $this->lang;
        $vars = $this->vars();
        $text = strtr(t(setting('license.renew_text'), $l), $vars);
        $plans = $this->license->renewPlans();
        $link = route('portal.license', $this->license->license_id).'#renew';

        return EmailTemplates::render('license_expiring', $l, [
            'full_name' => (string) $this->license->user?->name,
            'customer_email' => (string) $this->license->user?->email,
            'product' => (string) $vars['{product}'],
            'license' => (string) $this->license->license_id,
            'date' => (string) $vars['{date}'],
            'days' => (string) max(0, (int) $this->license->daysLeft()),
            'renew_url' => $link,
        ], fn (array $p) => [
            'message' => $text !== '' ? EmailDesign::p(nl2br(e($text)), $p) : '',
            'renew_plans' => $plans->isNotEmpty() ? EmailDesign::rows($plans->mapWithKeys(fn ($plan) => [
                e($plan->tr('name', $l)) => '<strong>'.e(money($plan->renewal_price_bdt ?: $plan->price_bdt)).'</strong>',
            ])->all(), $p) : '',
        ], ['subject' => strtr(t(setting('license.renew_subject'), $l), $vars) ?: null]);
    }
}
