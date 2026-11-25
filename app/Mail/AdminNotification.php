<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class AdminNotification extends Mailable
{
    use Queueable;

    public function __construct(public string $title, public array $rows, public ?string $link = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[GeckoX] '.$this->title);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.admin-notification');
    }
}
