<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderCompleted extends Mailable
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('site.mail.order_subject', ['number' => $this->order->number], $this->order->locale));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.order-completed');
    }
}
