<?php

namespace App\Mail;

use App\Models\Order;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailTemplates;
use App\Services\OnlineTools;
use App\Services\ToolFace;
use App\Support\Wording;

/**
 * The purchase confirmation, sent the moment an order is paid: order summary, license key (or download), a one-click
 * link into the customer's account and the invoice. Design: Outreach → Templates → Email → "Purchase confirmation".
 */
class OrderCompleted extends TemplatedMail
{
    public function __construct(public Order $order)
    {
        parent::__construct(static::compose($order));
    }

    public static function compose(Order $order): array
    {
        $locale = $order->locale === 'en' ? 'en' : 'bn';
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
            $product = $order->product ?? $order->plan?->product;
            $licensed = $product ? $product->sellsLicense() : (bool) $order->plan?->requires_license;
            $subscription = (bool) $product?->isSubscription();
            $portal = $order->user?->magicLoginUrl($order->license_key ? ($subscription ? 'portal.subscriptions' : 'portal.licenses') : 'portal.orders');
            $download = $order->downloadUrl();
            $note = $product ? $product->tr('download_note') : null;
            $tr = fn (string $key, array $r = []) => Wording::for($subscription, __($key, $r, $locale));

            $vars = [
                'full_name' => $order->customer_name,
                'customer_email' => $order->email,
                'order_number' => $order->number,
                'item' => $order->item_name,
                'amount' => money($order->amount, $order->currency ?: 'BDT'),
                'date' => ($order->paid_at ?? now())->translatedFormat('d M Y'),
                'valid_until' => $order->license_expires_at?->translatedFormat('d M Y') ?? '',
                'portal_url' => $portal ?: $order->statusUrl(),
                'order_url' => $order->statusUrl(),
                'invoice_url' => $order->invoiceUrl(),
            ];

            $blocks = function (array $p) use ($order, $product, $licensed, $subscription, $download, $note, $tr, $portal) {
                $license = '';
                if ($order->license_ref && OnlineTools::is($product?->license_product_code)) {
                    // An online tool opens with the website account: there is no key to type in.
                    $code = $product->license_product_code;
                    $license = EmailDesign::p(e(OnlineTools::text($code, 'in_browser')), $p).EmailDesign::button(e(OnlineTools::text($code, 'open_tool')).' →', e(OnlineTools::openUrl($code)), $p);
                } elseif ($licensed && ! $order->isService()) {
                    $license = $order->license_key
                        ? EmailDesign::label(e($tr($subscription ? 'portal.activation_key' : 'site.order.license_key')), $p).EmailDesign::code(e($order->license_key), $p)
                        : EmailDesign::box(e($tr('site.order.license_pending')), $p);
                }
                $downloadBox = $download
                    ? EmailDesign::label(e($tr('site.mail.download_title')), $p).EmailDesign::p(e($tr('site.mail.download_text')), $p)
                        .EmailDesign::button(e($tr('site.mail.download_button')).' ↓', e($download), $p)
                        .($note ? EmailDesign::small(nl2br(e($note)), $p) : '')
                    : '';
                $rows = [e($tr('site.order.number')) => e($order->number), e($tr('site.order.amount')) => e(money($order->amount, $order->currency ?: 'BDT'))];
                if ($order->license_expires_at) {
                    $rows[e($tr('site.order.valid_until'))] = e($order->license_expires_at->translatedFormat('d M Y'));
                }

                return [
                    'license_box' => $license,
                    'download_box' => $downloadBox,
                    'order_summary' => EmailDesign::rows($rows, $p).($portal ? EmailDesign::small(e($tr('site.mail.portal_note')), $p) : ''),
                ];
            };

            return EmailDesign::as(app(ToolFace::class)->of($product?->license_product_code), fn (): array => EmailTemplates::render('order_completed', $locale, $vars, $blocks, ['subscription' => $subscription]));
        } finally {
            app()->setLocale($previous);
        }
    }
}
