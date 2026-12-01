<?php

namespace App\Mail;

use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TicketReplyMail extends Mailable
{
    public function __construct(public Ticket $ticket, public TicketMessage $reply) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('portal.support.mail_subject', ['subject' => $this->ticket->subject, 'number' => $this->ticket->number], $this->lang()));
    }

    protected function lang(): string
    {
        return $this->ticket->locale === 'en' ? 'en' : 'bn';
    }

    public function content(): Content
    {
        return new Content(view: 'mail.ticket-reply', with: ['t' => $this->ticket, 'm' => $this->reply, 'l' => $this->lang()]);
    }
}
