<?php

namespace App\Mail;

use App\Models\Quote;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class QuoteMail extends Mailable
{
    public function __construct(public Quote $quote) {}

    public function envelope(): Envelope
    {
        $l = $this->quote->locale;

        return new Envelope(
            subject: __('site.quote.mail_subject', ['number' => $this->quote->number, 'title' => $this->quote->title], $l),
            replyTo: array_filter([setting('marketing.reply_to') ?: setting('general.email')]),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'mail.quote', with: ['q' => $this->quote, 'l' => $this->quote->locale]);
    }
}
