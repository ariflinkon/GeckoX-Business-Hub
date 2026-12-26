<?php

namespace App\Mail;

use App\Models\CheckoutCart;
use App\Services\CartRecovery;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailTemplates;
use App\Services\ToolFace;

/**
 * An abandoned-checkout reminder. Each step uses an e-mail template from Outreach → Templates (by default steps 1, 2
 * and 3: gentle nudge, value & support, last call with coupon); the subject and text written in the step go inside it.
 */
class CartRecoveryMail extends TemplatedMail
{
    public function __construct(public CheckoutCart $cart, public array $step, public array $vars)
    {
        parent::__construct(static::compose($cart, $step, $vars), [
            // One-click "stop" for mail apps (RFC 8058).
            'List-Unsubscribe' => '<'.$cart->stopUrl().'>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public static function compose(CheckoutCart $cart, array $step, array $vars): array
    {
        $locale = $cart->locale === 'en' ? 'en' : 'bn';
        $bn = $locale === 'bn';
        $key = (string) ($step['email_template'] ?? '') ?: CartRecovery::defaultTemplate((int) $cart->step);
        $plain = collect($vars)->mapWithKeys(fn ($v, $k) => [trim($k, '{}') => (string) $v])->all();
        $subject = strtr((string) t($step['subject'] ?? null, $locale), $vars);
        $text = strtr((string) t($step['text'] ?? null, $locale), $vars);
        $coupon = (string) ($step['coupon'] ?? '');

        return EmailDesign::as(app(ToolFace::class)->of($cart->plan->product->license_product_code), fn (): array => EmailTemplates::render($key, $locale, ['full_name' => $cart->name, 'customer_email' => $cart->email] + $plain, function (array $p) use ($cart, $locale, $bn, $text, $coupon) {
            $stop = '<a href="'.e($cart->stopUrl()).'" style="color:'.$p['muted'].'">'.($bn ? 'বন্ধ করুন' : 'Stop them').'</a>';

            return [
                'message' => $text !== '' ? EmailDesign::p(nl2br(e($text)), $p) : '',
                'content' => $text !== '' ? EmailDesign::p(nl2br(e($text)), $p) : '',
                'cart_summary' => EmailDesign::rows([
                    $bn ? 'প্রোডাক্ট' : 'Product' => '<strong>'.e($cart->plan->product->tr('name', $locale)).'</strong>',
                    $bn ? 'প্ল্যান' : 'Plan' => e($cart->plan->tr('name', $locale)),
                    $bn ? 'দাম' : 'Price' => e(money((float) $cart->amount)),
                ], $p),
                'coupon_box' => $coupon !== '' ? EmailTemplates::couponBox($coupon, $p, $locale).EmailDesign::small($bn ? 'লিংক খুললেই কোডটি বসে যাবে।' : 'The code is applied when you open the link.', $p) : '',
                'unsubscribe_footer' => ($bn ? 'এই অর্ডার নিয়ে আর রিমাইন্ডার চান না? ' : 'No more reminders about this order? ').$stop,
            ];
        }, ['subject' => $subject !== '' ? $subject : null, 'subscription' => $cart->plan->product->isSubscription()]));
    }
}
