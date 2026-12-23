<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Symfony\Component\Mime\Email;

/** An e-mail whose subject, HTML and text were already built (see App\Services\Mail\EmailTemplates::render()). */
class TemplatedMail extends Mailable
{
    /** @param array{subject: string, html: string, text: string, from_name?: string} $rendered */
    public function __construct(public array $rendered, public array $extraHeaders = [])
    {
        $text = (string) ($rendered['text'] ?? '');
        if ($text !== '') {
            $this->withSymfonyMessage(fn (Email $m) => $m->text($text));
        }
    }

    public function envelope(): Envelope
    {
        $name = $this->rendered['from_name'] ?? null;

        return new Envelope(from: $name === null ? null : new Address((string) config('mail.from.address'), $name), subject: $this->rendered['subject']);
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->extraHeaders);
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->rendered['html']);
    }
}
