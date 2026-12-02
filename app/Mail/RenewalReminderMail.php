<?php

namespace App\Mail;

use App\Models\License;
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
        return new Content(view: 'mail.renewal', with: [
            'l' => $this->lang, 'license' => $this->license,
            'text' => strtr(t(setting('license.renew_text'), $this->lang), $this->vars()),
            'plans' => $this->license->renewPlans(),
            'link' => route('portal.license', $this->license->license_id).'#renew',
        ]);
    }
}
