<?php

namespace App\Mail;

use App\Models\License;
use App\Services\Pricing;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Str;

class RenewalReminderMail extends Mailable
{
    public string $lang;

    public function __construct(public License $license)
    {
        // The language of the customer's last order, Bangla otherwise.
        $this->lang = $license->order?->locale === 'en' ? 'en' : 'bn';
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

    public function envelope(): Envelope
    {
        return new Envelope(subject: strtr(t(setting('license.renew_subject'), $this->lang), $this->vars()));
    }

    public function content(): Content
    {
        $plans = $this->license->upgradeable() ? $this->license->upgradePlans() : $this->license->renewPlans();
        // Each plan at this customer's own price (a kept renewal rate wins over the public price), in their currency.
        $pricing = app(Pricing::class);
        $currency = $this->license->order?->display_currency ?: 'BDT';
        $prices = $plans->mapWithKeys(function ($p) use ($pricing, $currency) {
            $q = $pricing->quote($p, $this->license->user, ! $this->license->upgradeable(), $currency);

            return [$p->id => money($q['subtotal'], $q['currency']).($q['custom'] ? ($this->lang === 'bn' ? ' (আপনার নির্ধারিত রেট)' : ' (your locked rate)') : '')];
        })->all();

        return new Content(view: 'mail.renewal', with: [
            'l' => $this->lang, 'license' => $this->license,
            'text' => strtr(t(setting('license.renew_text'), $this->lang), $this->vars()),
            'plans' => $plans,
            'prices' => $prices,
            'link' => $this->license->quickRenewUrl(),
        ]);
    }
}
