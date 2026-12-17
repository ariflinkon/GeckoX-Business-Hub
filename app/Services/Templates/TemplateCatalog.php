<?php

namespace App\Services\Templates;

use App\Services\Mail\EmailTemplateLibrary;

/**
 * The shared shape of Outreach → Templates: the three channels and the template categories every channel has
 * (the same flows exist as e-mail, SMS and WhatsApp versions, under the same keys).
 */
class TemplateCatalog
{
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'];

    public const CHANNEL_ICONS = ['whatsapp' => 'heroicon-o-chat-bubble-left-right', 'sms' => 'heroicon-o-chat-bubble-left', 'email' => 'heroicon-o-envelope'];

    /** Order, account and license messages the site sends by itself. */
    public const TRANSACTIONAL = 'transactional';

    /** Abandoned checkout reminders (Outreach → Cart recovery steps 1, 2, 3). */
    public const CART = 'cart';

    /** Trials and licenses: trial started / ending / ended, license ending / ended. */
    public const PRODUCT_FLOW = 'product_flow';

    /** A customer's life with you: onboarding, review request, win back, newsletter welcome. */
    public const CUSTOMER_FLOW = 'customer_flow';

    /** Turning interest into a sale: enquiry and quotation follow-ups, promotional offers. */
    public const FUNNEL = 'funnel';

    /** Selling a product category: new product in a category, category-wide offer, cross-sell. */
    public const PRODUCT_CATEGORY = 'product_category';

    /** Templates an admin writes from scratch. */
    public const CUSTOM = 'custom';

    public const CATEGORIES = [
        self::TRANSACTIONAL => 'Order & account',
        self::CART => 'Cart recovery',
        self::PRODUCT_FLOW => 'Product flow (trials & licenses)',
        self::CUSTOMER_FLOW => 'Customer flow',
        self::FUNNEL => 'Marketing funnel',
        self::PRODUCT_CATEGORY => 'Product category',
        self::CUSTOM => 'My templates',
    ];

    /** Categories whose messages carry an unsubscribe / stop line. */
    public static function isMarketing(?string $category): bool
    {
        return $category !== null && $category !== self::TRANSACTIONAL;
    }

    /** @return array<string, array{label: string, category: string, vars: list<string>, hint: string}> the built-in templates of one channel */
    public static function library(string $channel): array
    {
        return $channel === 'email' ? EmailTemplateLibrary::keys() : TextTemplateLibrary::keys($channel);
    }
}
