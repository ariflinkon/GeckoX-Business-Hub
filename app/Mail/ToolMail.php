<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A message a customer of ours sends to their own customer from an online tool. An answer goes to that business. */
class ToolMail extends Mailable
{
    public function __construct(public string $about, public string $body, public string $business, public string $answerTo) {}

    public function envelope(): Envelope
    {
        return new Envelope(from: new Address(config('mail.from.address'), $this->business), replyTo: [new Address($this->answerTo, $this->business)], subject: $this->about);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.tool-message', text: 'mail.tool-message-text');
    }
}
