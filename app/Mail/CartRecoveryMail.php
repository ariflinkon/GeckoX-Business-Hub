<?php

namespace App\Mail;

use App\Models\CheckoutCart;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

class CartRecoveryMail extends Mailable
{
    public function __construct(public CheckoutCart $cart, public array $step, public array $vars) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: strtr((string) t($this->step['subject'] ?? null, $this->cart->locale), $this->vars));
    }

    public function headers(): Headers
    {
        // One-click "stop" for mail apps (RFC 8058).
        return new Headers(text: ['List-Unsubscribe' => '<'.$this->cart->stopUrl().'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click']);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.cart-recovery', with: [
            'locale' => $this->cart->locale,
            'heading' => strtr((string) t($this->step['subject'] ?? null, $this->cart->locale), $this->vars),
            'text' => strtr((string) t($this->step['text'] ?? null, $this->cart->locale), $this->vars),
            'link' => $this->vars['{link}'],
            'coupon' => $this->step['coupon'] ?? null,
        ]);
    }
}
