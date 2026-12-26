<?php

namespace App\Services\Mail;

use App\Services\Templates\TemplateCatalog;

/**
 * The ready-made e-mail designs: every e-mail the site sends, in English and Bangla, built from a few blocks so each
 * one exists as a light and a dark version of both layouts (see EmailDesign). Admins load one into the editor
 * (Outreach → Templates → Email → Load a ready-made design), change it, or import their own.
 *
 * Block specs: ['label', text], ['h1', text], ['p', text], ['muted', text], ['small', text], ['box', html],
 * ['button', label, url], ['code', text], ['raw', html or {placeholder}], ['divider'].
 */
class EmailTemplateLibrary
{
    /** Order, account and license e-mails: sent by the site itself. */
    public const TRANSACTIONAL = TemplateCatalog::TRANSACTIONAL;

    /** Abandoned checkout reminders (Outreach → Cart recovery steps 1, 2, 3). */
    public const CART = TemplateCatalog::CART;

    public const CATEGORIES = TemplateCatalog::CATEGORIES;

    /** @return array<string, array{label: string, category: string, vars: list<string>, blocks: list<string>, hint: string}> */
    public static function keys(): array
    {
        return collect(self::content())->map(fn (array $t) => [
            'label' => $t['label'], 'category' => $t['category'], 'vars' => $t['vars'], 'blocks' => $t['blocks'] ?? [], 'hint' => $t['hint'] ?? '',
        ])->all();
    }

    /** @return array{subject: string, preheader: string, body: string} the inner HTML of one design, for one theme */
    public static function design(string $key, string $locale = 'bn', string $theme = 'light'): array
    {
        $t = self::content()[$key] ?? null;
        if (! $t) {
            return ['subject' => '', 'preheader' => '', 'body' => ''];
        }
        $l = in_array($locale, ['bn', 'en'], true) ? $locale : 'bn';
        $p = EmailDesign::palette($theme);

        return [
            'subject' => $t[$l]['subject'],
            'preheader' => $t[$l]['preheader'] ?? '',
            'body' => self::blocks($t[$l]['body'], $p),
        ];
    }

    /** The whole document (layout + body), as stored in a template. */
    public static function document(string $key, string $locale = 'bn', string $theme = 'light', string $layout = 'card'): string
    {
        $d = self::design($key, $locale, $theme);
        $footer = self::hasFooter($key) ? '{unsubscribe_footer}' : null;

        return EmailDesign::wrap($d['body'], $theme, $layout, $locale, '{preheader}', $footer);
    }

    /** Campaign, automation and cart e-mails carry an unsubscribe / stop line at the bottom (so do own templates, unless they are "Order & account"). */
    public static function hasFooter(string $key, ?string $category = null): bool
    {
        $category = self::content()[$key]['category'] ?? $category ?? (str_starts_with($key, 'custom_') ? TemplateCatalog::CUSTOM : null);

        return TemplateCatalog::isMarketing($category);
    }

    public static function blocks(array $specs, array $p): string
    {
        $link = fn (string $html) => preg_replace('/<a (?![^>]*style=)/', '<a style="color:'.$p['link'].'" ', $html);
        $out = '';
        foreach ($specs as $b) {
            $out .= match ($b[0]) {
                'label' => EmailDesign::label($b[1], $p),
                'h1' => EmailDesign::h1($b[1], $p),
                'p' => EmailDesign::p($link($b[1]), $p),
                'muted' => EmailDesign::p($link($b[1]), $p, true),
                'small' => EmailDesign::small($link($b[1]), $p),
                'box' => EmailDesign::box($link($b[1]), $p),
                'button' => EmailDesign::button($b[1], $b[2], $p, (bool) ($b[3] ?? false)),
                'code' => EmailDesign::code($b[1], $p),
                'divider' => EmailDesign::divider($p),
                default => $b[1] ?? '',
            };
        }

        return $out;
    }

    /** The copy of every design. Placeholders in {braces}; {…} blocks are HTML the site builds when sending. */
    protected static function content(): array
    {
        $help = ['en' => 'Questions? Reply to this e-mail or write to {support_email}.', 'bn' => 'কোনো প্রশ্ন থাকলে এই ইমেইলের উত্তর দিন অথবা {support_email}-এ লিখুন।'];

        return [
            // ------------------------------------------------------------ order & account
            'order_completed' => [
                'label' => 'Purchase confirmation', 'category' => self::TRANSACTIONAL,
                'hint' => 'Sent the moment an order is paid, with the license key, downloads, portal link and invoice.',
                'vars' => ['order_number', 'item', 'amount', 'date', 'valid_until', 'portal_url', 'order_url', 'invoice_url'],
                'blocks' => ['license_box', 'download_box', 'order_summary'],
                'en' => ['subject' => 'Order {order_number} is confirmed', 'preheader' => 'Payment received for {item}. Your license and receipt are inside.', 'body' => [
                    ['label', 'Payment received'],
                    ['h1', 'Thanks, {name}! Your order is confirmed.'],
                    ['p', 'We have received your payment for <strong>{item}</strong>. Everything you need is below.'],
                    ['raw', '{license_box}'], ['raw', '{download_box}'], ['raw', '{order_summary}'],
                    ['button', 'Open my account', '{portal_url}'],
                    ['small', 'Invoice: <a href="{invoice_url}">download</a> · Order: <a href="{order_url}">{order_number}</a>'],
                    ['small', $help['en']],
                ]],
                'bn' => ['subject' => 'অর্ডার {order_number} নিশ্চিত হয়েছে', 'preheader' => '{item}-এর পেমেন্ট পেয়েছি। লাইসেন্স ও রসিদ ভেতরে।', 'body' => [
                    ['label', 'পেমেন্ট পেয়েছি'],
                    ['h1', 'ধন্যবাদ, {name}! আপনার অর্ডার নিশ্চিত হয়েছে।'],
                    ['p', '<strong>{item}</strong>-এর পেমেন্ট আমরা পেয়েছি। দরকারি সবকিছু নিচে দেওয়া আছে।'],
                    ['raw', '{license_box}'], ['raw', '{download_box}'], ['raw', '{order_summary}'],
                    ['button', 'আমার অ্যাকাউন্ট খুলুন', '{portal_url}'],
                    ['small', 'ইনভয়েস: <a href="{invoice_url}">ডাউনলোড</a> · অর্ডার: <a href="{order_url}">{order_number}</a>'],
                    ['small', $help['bn']],
                ]],
            ],
            'account_welcome' => [
                'label' => 'Welcome: account created', 'category' => self::TRANSACTIONAL,
                'hint' => 'Sent right after someone creates an account (Outreach → Channel Settings → Email can switch it off).',
                'vars' => ['portal_url', 'products_url'],
                'en' => ['subject' => 'Welcome to {site_name}, {name}', 'preheader' => 'Your account is ready: software, downloads and support in one place.', 'body' => [
                    ['label', 'Welcome'],
                    ['h1', 'Your account is ready, {name}'],
                    ['p', 'From your account you can buy software, see and renew what you bought, download files and get help.'],
                    ['box', '✓ Your software and renewals in one place<br>✓ Download links and invoices<br>✓ Support tickets, answered by e-mail'],
                    ['button', 'Go to my account', '{portal_url}'],
                    ['small', 'Looking for software? <a href="{products_url}">See all products</a>.'],
                    ['small', 'You signed up with {customer_email}. If this was not you, you can ignore this e-mail.'],
                ]],
                'bn' => ['subject' => '{site_name}-এ স্বাগতম, {name}', 'preheader' => 'আপনার অ্যাকাউন্ট তৈরি: সফটওয়্যার, ডাউনলোড আর সাপোর্ট এক জায়গায়।', 'body' => [
                    ['label', 'স্বাগতম'],
                    ['h1', 'আপনার অ্যাকাউন্ট তৈরি হয়েছে, {name}'],
                    ['p', 'অ্যাকাউন্ট থেকে সফটওয়্যার কিনতে, কেনা সফটওয়্যার দেখতে ও রিনিউ করতে, ফাইল ডাউনলোড করতে আর সাহায্য নিতে পারবেন।'],
                    ['box', '✓ সব সফটওয়্যার ও রিনিউ এক জায়গায়<br>✓ ডাউনলোড লিংক ও ইনভয়েস<br>✓ সাপোর্ট টিকিট, উত্তর ইমেইলে'],
                    ['button', 'আমার অ্যাকাউন্টে যান', '{portal_url}'],
                    ['small', 'সফটওয়্যার খুঁজছেন? <a href="{products_url}">সব প্রোডাক্ট দেখুন</a>।'],
                    ['small', 'আপনি {customer_email} দিয়ে সাইন আপ করেছেন। এটা আপনি না হলে এই ইমেইলটি উপেক্ষা করুন।'],
                ]],
            ],
            'verify_email' => [
                'label' => 'Confirm e-mail address', 'category' => self::TRANSACTIONAL,
                'hint' => 'Sent on sign-up when "Require e-mail verification" is on, and when the customer asks for a new link.',
                'vars' => ['verify_url', 'expire_minutes'],
                'en' => ['subject' => 'Confirm your e-mail address', 'preheader' => 'One click to confirm {customer_email}.', 'body' => [
                    ['h1', 'Confirm your e-mail address'],
                    ['p', 'Hi {name}, please confirm that {customer_email} is your e-mail address. It keeps your account and receipts safe.'],
                    ['button', 'Confirm my e-mail', '{verify_url}'],
                    ['small', 'The button works for {expire_minutes} minutes. If you did not create an account, you can ignore this e-mail.'],
                ]],
                'bn' => ['subject' => 'আপনার ইমেইল ঠিকানা নিশ্চিত করুন', 'preheader' => 'এক ক্লিকে {customer_email} নিশ্চিত করুন।', 'body' => [
                    ['h1', 'আপনার ইমেইল ঠিকানা নিশ্চিত করুন'],
                    ['p', '{name}, {customer_email} আপনার ইমেইল কি না নিশ্চিত করুন। এতে আপনার অ্যাকাউন্ট ও রসিদ নিরাপদ থাকে।'],
                    ['button', 'ইমেইল নিশ্চিত করুন', '{verify_url}'],
                    ['small', 'বাটনটি {expire_minutes} মিনিট কাজ করবে। আপনি অ্যাকাউন্ট না খুলে থাকলে এই ইমেইলটি উপেক্ষা করুন।'],
                ]],
            ],
            'password_reset' => [
                'label' => 'Password reset', 'category' => self::TRANSACTIONAL,
                'hint' => 'Sent from "Forgot password?" on the sign-in page.',
                'vars' => ['reset_url', 'expire_minutes'],
                'en' => ['subject' => 'Reset your password', 'preheader' => 'A link to choose a new password.', 'body' => [
                    ['h1', 'Reset your password'],
                    ['p', 'Hi {name}, someone (hopefully you) asked to reset the password for {customer_email}.'],
                    ['button', 'Choose a new password', '{reset_url}'],
                    ['small', 'The link works for {expire_minutes} minutes. If you did not ask for this, nothing changes and you can ignore this e-mail.'],
                ]],
                'bn' => ['subject' => 'পাসওয়ার্ড রিসেট করুন', 'preheader' => 'নতুন পাসওয়ার্ড বেছে নেওয়ার লিংক।', 'body' => [
                    ['h1', 'পাসওয়ার্ড রিসেট করুন'],
                    ['p', '{name}, {customer_email}-এর পাসওয়ার্ড রিসেটের অনুরোধ এসেছে।'],
                    ['button', 'নতুন পাসওয়ার্ড দিন', '{reset_url}'],
                    ['small', 'লিংকটি {expire_minutes} মিনিট কাজ করবে। আপনি অনুরোধ না করে থাকলে কিছুই বদলাবে না, ইমেইলটি উপেক্ষা করুন।'],
                ]],
            ],
            'license_expiring' => [
                'label' => 'License renewal reminder', 'category' => self::TRANSACTIONAL,
                'hint' => 'Sent before a term license ends, on the days set in Outreach → Templates. {message} is the text written there.',
                'vars' => ['product', 'license', 'date', 'days', 'renew_url'],
                'blocks' => ['message', 'renew_plans'],
                'en' => ['subject' => '{product} ends on {date}', 'preheader' => 'Renew in a minute and keep everything running.', 'body' => [
                    ['label', 'Renewal reminder'],
                    ['h1', '{product} ends on {date}'],
                    ['raw', '{message}'], ['raw', '{renew_plans}'],
                    ['button', 'Renew now', '{renew_url}'],
                    ['small', 'License {license}. Renewing early adds the new time on top of what is left, so nothing is lost.'],
                ]],
                'bn' => ['subject' => '{product}-এর মেয়াদ শেষ {date}', 'preheader' => 'এক মিনিটে রিনিউ করে সব চালু রাখুন।', 'body' => [
                    ['label', 'রিনিউ রিমাইন্ডার'],
                    ['h1', '{product}-এর মেয়াদ শেষ হচ্ছে {date}'],
                    ['raw', '{message}'], ['raw', '{renew_plans}'],
                    ['button', 'এখনই রিনিউ করুন', '{renew_url}'],
                    ['small', 'লাইসেন্স {license}। আগে রিনিউ করলেও বাকি দিনের সাথে নতুন মেয়াদ যোগ হয়, কিছুই নষ্ট হয় না।'],
                ]],
            ],

            // ------------------------------------------------------------ abandoned checkout (3 angles)
            'cart_reminder_1' => [
                'label' => 'Cart reminder 1: gentle nudge (30–60 min)', 'category' => self::CART,
                'hint' => 'First reminder. {message} is the step text from Outreach → Cart recovery → Reminder steps.',
                'vars' => ['product', 'plan', 'amount', 'link'], 'blocks' => ['message', 'cart_summary', 'coupon_box'],
                'en' => ['subject' => 'Your {product} order is saved', 'preheader' => 'One click and you are back where you left off.', 'body' => [
                    ['label', 'Your order is saved'],
                    ['h1', 'Finish your {product} order'],
                    ['raw', '{message}'], ['raw', '{cart_summary}'], ['raw', '{coupon_box}'],
                    ['button', 'Continue my order', '{link}'],
                    ['small', 'Takes about a minute: everything you typed is already filled in.'],
                ]],
                'bn' => ['subject' => '{product}-এর অর্ডারটি সেভ করা আছে', 'preheader' => 'এক ক্লিকে যেখানে ছিলেন সেখান থেকে শুরু করুন।', 'body' => [
                    ['label', 'অর্ডার সেভ আছে'],
                    ['h1', '{product}-এর অর্ডারটি শেষ করুন'],
                    ['raw', '{message}'], ['raw', '{cart_summary}'], ['raw', '{coupon_box}'],
                    ['button', 'অর্ডার চালিয়ে যান', '{link}'],
                    ['small', 'এক মিনিটের কাজ: যা লিখেছিলেন সব আগে থেকেই পূরণ করা আছে।'],
                ]],
            ],
            'cart_reminder_2' => [
                'label' => 'Cart reminder 2: value & support (24 h)', 'category' => self::CART,
                'hint' => 'Second reminder: answers doubts and offers help.',
                'vars' => ['product', 'plan', 'amount', 'link'], 'blocks' => ['message', 'cart_summary', 'coupon_box'],
                'en' => ['subject' => 'Questions about {product}? We can help', 'preheader' => 'Instant license, setup help in Bangla or English.', 'body' => [
                    ['label', 'Still deciding?'],
                    ['h1', 'Not sure about {product}? A real person can help.'],
                    ['raw', '{message}'],
                    ['box', '✓ License delivered by e-mail the moment you pay<br>✓ Setup help in Bangla or English<br>✓ Pay with bKash, Nagad or card'],
                    ['raw', '{cart_summary}'], ['raw', '{coupon_box}'],
                    ['button', 'Continue my order', '{link}'],
                    ['small', 'Prefer to talk first? Reply to this e-mail and we will call you back.'],
                ]],
                'bn' => ['subject' => '{product} নিয়ে প্রশ্ন আছে? আমরা সাহায্য করব', 'preheader' => 'সাথে সাথে লাইসেন্স, বাংলা বা ইংরেজিতে সেটআপ সহায়তা।', 'body' => [
                    ['label', 'এখনো ভাবছেন?'],
                    ['h1', '{product} নিয়ে দ্বিধা? একজন মানুষ সাহায্য করবেন।'],
                    ['raw', '{message}'],
                    ['box', '✓ পেমেন্টের সাথে সাথে ইমেইলে লাইসেন্স<br>✓ বাংলা বা ইংরেজিতে সেটআপ সহায়তা<br>✓ bKash, Nagad বা কার্ডে পেমেন্ট'],
                    ['raw', '{cart_summary}'], ['raw', '{coupon_box}'],
                    ['button', 'অর্ডার চালিয়ে যান', '{link}'],
                    ['small', 'আগে কথা বলতে চান? এই ইমেইলের উত্তর দিন, আমরা ফোন করব।'],
                ]],
            ],
            'cart_reminder_3' => [
                'label' => 'Cart reminder 3: last call + coupon (48–72 h)', 'category' => self::CART,
                'hint' => 'Last reminder. Add a coupon to the step in Outreach → Cart recovery → Reminder steps to show {coupon_box}.',
                'vars' => ['product', 'plan', 'amount', 'link', 'coupon'], 'blocks' => ['message', 'cart_summary', 'coupon_box'],
                'en' => ['subject' => 'Last reminder: your {product} order', 'preheader' => 'Your saved order will not wait much longer.', 'body' => [
                    ['label', 'Last reminder'],
                    ['h1', 'Your saved {product} order expires soon'],
                    ['raw', '{message}'], ['raw', '{coupon_box}'], ['raw', '{cart_summary}'],
                    ['button', 'Complete my order now', '{link}'],
                    ['small', 'This is the last e-mail about this order.'],
                ]],
                'bn' => ['subject' => 'শেষ রিমাইন্ডার: {product}-এর অর্ডার', 'preheader' => 'সেভ করা অর্ডারটি আর বেশিদিন থাকবে না।', 'body' => [
                    ['label', 'শেষ রিমাইন্ডার'],
                    ['h1', '{product}-এর সেভ করা অর্ডার শিগগিরই বাতিল হবে'],
                    ['raw', '{message}'], ['raw', '{coupon_box}'], ['raw', '{cart_summary}'],
                    ['button', 'এখনই অর্ডার শেষ করুন', '{link}'],
                    ['small', 'এই অর্ডার নিয়ে এটাই শেষ ইমেইল।'],
                ]],
            ],

            // ------------------------------------------------------------ automations & campaigns: product flow, customer flow, funnel
            'trial_started' => self::marketing(TemplateCatalog::PRODUCT_FLOW, 'Trial started: onboarding guide', ['product', 'date', 'link'],
                ['en' => ['Your {product} trial is ready', 'Here is how to get the most out of it.', [
                    ['label', 'Trial started'],
                    ['h1', 'Your {product} trial is ready, {name}'],
                    ['p', 'Your free trial runs until <strong>{date}</strong>. Three steps that make it worth it:'],
                    ['box', '<strong>1.</strong> Open or download the software from your account.<br><strong>2.</strong> Add a few of your own products, customers or records.<br><strong>3.</strong> Open the reports: that is where most of the time is saved.'],
                    ['raw', '{content}'],
                    ['button', 'Open my account', '{link}'],
                    ['small', 'Stuck? Reply to this e-mail and we will help you set it up.'],
                ]], 'bn' => ['{product}-এর ট্রায়াল চালু হয়েছে', 'সবচেয়ে বেশি কাজে লাগাতে যা করবেন।', [
                    ['label', 'ট্রায়াল শুরু'],
                    ['h1', '{name}, আপনার {product} ট্রায়াল চালু'],
                    ['p', 'ফ্রি ট্রায়াল চলবে <strong>{date}</strong> পর্যন্ত। কাজে লাগানোর তিনটি ধাপ:'],
                    ['box', '<strong>১.</strong> আপনার অ্যাকাউন্ট থেকে সফটওয়্যারটি খুলুন বা ডাউনলোড করুন।<br><strong>২.</strong> নিজের কিছু প্রোডাক্ট, কাস্টমার বা রেকর্ড যোগ করুন।<br><strong>৩.</strong> রিপোর্টগুলো দেখুন: সবচেয়ে বেশি সময় বাঁচে এখানেই।'],
                    ['raw', '{content}'],
                    ['button', 'আমার অ্যাকাউন্ট খুলুন', '{link}'],
                    ['small', 'আটকে গেলে এই ইমেইলের উত্তর দিন, আমরা সেটআপে সাহায্য করব।'],
                ]]]),
            'trial_expiring' => self::marketing(TemplateCatalog::PRODUCT_FLOW, 'Trial ending soon: upgrade', ['product', 'date', 'days', 'link'],
                ['en' => ['Your {product} trial ends in {days} days', 'Upgrade now and keep everything you set up.', [
                    ['label', 'Trial ending soon'],
                    ['h1', '{days} days left on your {product} trial'],
                    ['p', 'Your trial ends on {date}. Upgrade before then and everything you have set up keeps working, with no reinstall.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'Upgrade to paid', '{link}'],
                    ['small', 'Not sure which plan fits? Reply and we will suggest one.'],
                ]], 'bn' => ['{product} ট্রায়াল শেষ হবে {days} দিনে', 'এখনই আপগ্রেড করুন, সেটআপ যা করেছেন সব থাকবে।', [
                    ['label', 'ট্রায়াল শেষ হচ্ছে'],
                    ['h1', '{product} ট্রায়ালের আর {days} দিন বাকি'],
                    ['p', 'ট্রায়াল শেষ হবে {date}। তার আগে আপগ্রেড করলে যা সেটআপ করেছেন সব চালু থাকবে, আবার ইনস্টল করতে হবে না।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'পেইড প্ল্যানে আপগ্রেড', '{link}'],
                    ['small', 'কোন প্ল্যান ঠিক বুঝতে পারছেন না? উত্তর দিন, আমরা সাজেস্ট করব।'],
                ]]]),
            'trial_expired' => self::marketing(TemplateCatalog::PRODUCT_FLOW, 'Trial expired: win-back offer', ['product', 'date', 'link', 'coupon'],
                ['en' => ['Your {product} trial has ended', 'Your data is safe. Pick up where you left off.', [
                    ['label', 'Trial ended'],
                    ['h1', 'Your {product} trial has ended'],
                    ['p', 'Hi {name}, your trial ended on {date}. Your data is still here: upgrade and carry on exactly where you stopped.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'Upgrade now', '{link}'],
                    ['small', 'Was something missing? Reply and tell us: we read every answer.'],
                ]], 'bn' => ['{product} ট্রায়াল শেষ হয়েছে', 'আপনার ডেটা নিরাপদ আছে। যেখানে ছিলেন সেখান থেকে শুরু করুন।', [
                    ['label', 'ট্রায়াল শেষ'],
                    ['h1', '{product} ট্রায়ালের মেয়াদ শেষ'],
                    ['p', '{name}, আপনার ট্রায়াল শেষ হয়েছে {date}। ডেটা এখনো আছে: আপগ্রেড করলে ঠিক যেখানে থেমেছিলেন সেখান থেকেই চলবে।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'এখনই আপগ্রেড করুন', '{link}'],
                    ['small', 'কিছু কম মনে হয়েছে? উত্তর দিয়ে জানান, আমরা প্রতিটি উত্তর পড়ি।'],
                ]]]),
            'license_expiring_soon' => self::marketing(TemplateCatalog::PRODUCT_FLOW, 'License expiring (7 / 3 / 1 days)', ['product', 'license', 'date', 'days', 'link'],
                ['en' => ['{product} expires in {days} days', 'Renew in one click at your current rate.', [
                    ['label', 'Renewal'],
                    ['h1', '{product} expires in {days} days'],
                    ['p', 'Your license {license} ends on <strong>{date}</strong>. Renew now and the new time is added on top, so nothing is lost by renewing early.'],
                    ['raw', '{content}'],
                    ['button', 'Renew now', '{link}'],
                    ['small', 'Your renewal uses the price saved on your account.'],
                ]], 'bn' => ['{product}-এর মেয়াদ শেষ {days} দিনে', 'আপনার বর্তমান দামে এক ক্লিকে রিনিউ করুন।', [
                    ['label', 'রিনিউ'],
                    ['h1', '{product}-এর মেয়াদ শেষ হবে {days} দিনে'],
                    ['p', 'আপনার লাইসেন্স {license}-এর মেয়াদ শেষ <strong>{date}</strong>। এখন রিনিউ করলে নতুন মেয়াদ বাকি দিনের সাথে যোগ হবে, কিছুই নষ্ট হবে না।'],
                    ['raw', '{content}'],
                    ['button', 'এখনই রিনিউ করুন', '{link}'],
                    ['small', 'আপনার অ্যাকাউন্টে সেভ করা দামেই রিনিউ হবে।'],
                ]]]),
            'license_expired' => self::marketing(TemplateCatalog::PRODUCT_FLOW, 'License expired: renew', ['product', 'license', 'date', 'link', 'coupon'],
                ['en' => ['Your {product} license has expired', 'Renew to switch it back on. Your data is safe.', [
                    ['label', 'License expired'],
                    ['h1', 'Your {product} license has expired'],
                    ['p', 'License {license} ended on {date}. Renew to switch it back on: your data and settings are kept.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'Renew my license', '{link}'],
                    ['small', 'Need more time to decide? Reply and we can help.'],
                ]], 'bn' => ['{product}-এর লাইসেন্সের মেয়াদ শেষ', 'আবার চালু করতে রিনিউ করুন। আপনার ডেটা নিরাপদ।', [
                    ['label', 'মেয়াদ শেষ'],
                    ['h1', '{product}-এর লাইসেন্সের মেয়াদ শেষ হয়েছে'],
                    ['p', 'লাইসেন্স {license}-এর মেয়াদ শেষ হয়েছে {date}। রিনিউ করলে আবার চালু হবে: ডেটা ও সেটিংস সব থাকবে।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'লাইসেন্স রিনিউ করুন', '{link}'],
                    ['small', 'সিদ্ধান্ত নিতে সময় লাগছে? উত্তর দিন, আমরা সাহায্য করব।'],
                ]]]),
            'onboarding' => self::marketing(TemplateCatalog::CUSTOMER_FLOW, 'After purchase: getting started', ['product', 'order_number', 'link'],
                ['en' => ['Getting started with {product}', 'Three quick steps to set it up right.', [
                    ['label', 'Getting started'],
                    ['h1', 'Make the most of {product}'],
                    ['p', 'Thanks again for your order, {name}. Customers who do these three things in the first week get the most out of it:'],
                    ['box', '<strong>1.</strong> Activate on your main computer or phone.<br><strong>2.</strong> Import or add your existing data.<br><strong>3.</strong> Ask us for a free 15-minute walkthrough.'],
                    ['raw', '{content}'],
                    ['button', 'Open my account', '{link}'],
                    ['small', 'Reply to this e-mail any time: a real person answers.'],
                ]], 'bn' => ['{product} দিয়ে শুরু করুন', 'ঠিকভাবে সেটআপের তিনটি সহজ ধাপ।', [
                    ['label', 'শুরু করুন'],
                    ['h1', '{product} থেকে সর্বোচ্চ সুবিধা নিন'],
                    ['p', 'অর্ডারের জন্য আবারও ধন্যবাদ, {name}। প্রথম সপ্তাহে এই তিনটি কাজ করলে সবচেয়ে বেশি সুবিধা পাবেন:'],
                    ['box', '<strong>১.</strong> মূল কম্পিউটার বা ফোনে অ্যাক্টিভেট করুন।<br><strong>২.</strong> আগের ডেটা ইমপোর্ট বা যোগ করুন।<br><strong>৩.</strong> ১৫ মিনিটের ফ্রি ওয়াকথ্রু চেয়ে নিন।'],
                    ['raw', '{content}'],
                    ['button', 'আমার অ্যাকাউন্ট খুলুন', '{link}'],
                    ['small', 'যেকোনো সময় এই ইমেইলের উত্তর দিন: একজন মানুষ উত্তর দেবেন।'],
                ]]]),
            'review_request' => self::marketing(TemplateCatalog::CUSTOMER_FLOW, 'Review / feedback request', ['product', 'link'],
                ['en' => ['How is {product} working for you?', 'Two minutes of feedback helps us a lot.', [
                    ['h1', 'How is {product} working for you, {name}?'],
                    ['p', 'You have been using {product} for a while now. Would you share how it is going? Good or bad, it helps us improve and helps other businesses decide.'],
                    ['raw', '{content}'],
                    ['button', 'Share my feedback', '{link}'],
                    ['small', 'Having a problem instead? Reply to this e-mail and we will fix it first.'],
                ]], 'bn' => ['{product} কেমন কাজ করছে?', 'দুই মিনিটের মতামত আমাদের অনেক সাহায্য করে।', [
                    ['h1', '{name}, {product} কেমন কাজ করছে?'],
                    ['p', 'কিছুদিন হলো {product} ব্যবহার করছেন। কেমন চলছে জানাবেন? ভালো-মন্দ যা-ই হোক, এতে আমরা উন্নতি করতে পারি আর অন্য ব্যবসাগুলোও সিদ্ধান্ত নিতে পারে।'],
                    ['raw', '{content}'],
                    ['button', 'মতামত দিন', '{link}'],
                    ['small', 'কোনো সমস্যা হচ্ছে? এই ইমেইলের উত্তর দিন, আগে সেটা ঠিক করি।'],
                ]]]),
            'lead_follow_up' => self::marketing(TemplateCatalog::FUNNEL, 'Lead follow-up', ['link'],
                ['en' => ['Following up on your enquiry', 'Happy to answer any question, in Bangla or English.', [
                    ['h1', 'Thanks for getting in touch, {name}'],
                    ['p', 'We wanted to make sure your enquiry got the attention it deserves. If it is easier, reply with a good time to call, or send us a WhatsApp message.'],
                    ['raw', '{content}'],
                    ['button', 'Talk to us', '{link}'],
                    ['small', 'GeckoX Studio (marketing) and GeckoX Technology (software, apps, websites).'],
                ]], 'bn' => ['আপনার জিজ্ঞাসার বিষয়ে', 'বাংলা বা ইংরেজিতে যেকোনো প্রশ্নের উত্তর দিতে আমরা প্রস্তুত।', [
                    ['h1', 'যোগাযোগের জন্য ধন্যবাদ, {name}'],
                    ['p', 'আপনার জিজ্ঞাসাটি যেন ঠিকমতো দেখা হয়, তাই আবার লিখছি। সুবিধা হলে কখন ফোন করলে ভালো হয় জানিয়ে উত্তর দিন, অথবা WhatsApp-এ মেসেজ দিন।'],
                    ['raw', '{content}'],
                    ['button', 'আমাদের সাথে কথা বলুন', '{link}'],
                    ['small', 'GeckoX স্টুডিও (মার্কেটিং) ও GeckoX টেকনোলজি (সফটওয়্যার, অ্যাপ, ওয়েবসাইট)।'],
                ]]]),
            'quote_follow_up' => self::marketing(TemplateCatalog::FUNNEL, 'Quote follow-up', ['quote_number', 'link'],
                ['en' => ['Your quotation {quote_number}', 'Any questions about the proposal? We are here.', [
                    ['h1', 'Did you get a chance to look at quotation {quote_number}?'],
                    ['p', 'Hi {name}, we are happy to adjust the scope, timeline or payment schedule so it fits your business.'],
                    ['raw', '{content}'],
                    ['button', 'View quotation', '{link}'],
                    ['small', 'Reply to this e-mail with any question.'],
                ]], 'bn' => ['আপনার কোটেশন {quote_number}', 'প্রস্তাব নিয়ে কোনো প্রশ্ন? আমরা আছি।', [
                    ['h1', 'কোটেশন {quote_number} দেখার সুযোগ হয়েছে?'],
                    ['p', '{name}, আপনার ব্যবসার সাথে মিলিয়ে কাজের পরিধি, সময় বা পেমেন্টের ধাপ বদলাতে আমরা প্রস্তুত।'],
                    ['raw', '{content}'],
                    ['button', 'কোটেশন দেখুন', '{link}'],
                    ['small', 'যেকোনো প্রশ্ন এই ইমেইলের উত্তরে লিখুন।'],
                ]]]),
            'promo_coupon' => self::marketing(TemplateCatalog::FUNNEL, 'Seasonal / promotional coupon', ['link', 'coupon'],
                ['en' => ['A special offer for you, {name}', 'Use the code inside before it expires.', [
                    ['label', 'Limited-time offer'],
                    ['h1', 'Save on GeckoX software this season'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'Shop now', '{link}'],
                    ['small', 'The code works at checkout for new purchases and renewals until the offer ends.'],
                ]], 'bn' => ['{name}, আপনার জন্য বিশেষ অফার', 'মেয়াদ শেষের আগে ভেতরের কোডটি ব্যবহার করুন।', [
                    ['label', 'সীমিত সময়ের অফার'],
                    ['h1', 'এই মৌসুমে GeckoX সফটওয়্যারে সাশ্রয়'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'এখনই কিনুন', '{link}'],
                    ['small', 'অফার চলাকালীন নতুন কেনাকাটা ও রিনিউ দুটোতেই চেকআউটে কোডটি কাজ করবে।'],
                ]]]),
            'win_back' => self::marketing(TemplateCatalog::CUSTOMER_FLOW, 'Win back: no purchase for a while', ['link', 'coupon'],
                ['en' => ['We have new things for you, {name}', 'See what is new at GeckoX.', [
                    ['h1', 'It has been a while, {name}'],
                    ['p', 'We have added new features and products since your last visit. Here is a quick look, and a little thank-you for coming back.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'See what is new', '{link}'],
                ]], 'bn' => ['{name}, আপনার জন্য নতুন কিছু আছে', 'GeckoX-এ নতুন কী এসেছে দেখুন।', [
                    ['h1', 'অনেক দিন দেখা নেই, {name}'],
                    ['p', 'আপনার শেষ ভিজিটের পর নতুন ফিচার ও প্রোডাক্ট এসেছে। এক নজরে দেখে নিন, আর ফিরে আসার জন্য ছোট্ট একটি ধন্যবাদ।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'নতুন কী আছে দেখুন', '{link}'],
                ]]]),
            'newsletter_welcome' => self::marketing(TemplateCatalog::CUSTOMER_FLOW, 'Welcome: newsletter sign-up', ['link'],
                ['en' => ['Welcome to the {site_name} newsletter', 'Practical tips on software, ads and selling online.', [
                    ['h1', 'Thanks for joining, {name}'],
                    ['p', 'Expect practical guides on ads, tracking, websites and business software, plus early access to offers. Never more than a couple of e-mails a month.'],
                    ['raw', '{content}'],
                    ['button', 'Visit {site_name}', '{link}'],
                ]], 'bn' => ['{site_name} নিউজলেটারে স্বাগতম', 'সফটওয়্যার, বিজ্ঞাপন আর অনলাইনে বিক্রির কাজের টিপস।', [
                    ['h1', 'যোগ দেওয়ার জন্য ধন্যবাদ, {name}'],
                    ['p', 'বিজ্ঞাপন, ট্র্যাকিং, ওয়েবসাইট আর বিজনেস সফটওয়্যার নিয়ে কাজের গাইড আর অফারের আগাম খবর পাবেন। মাসে দু-একটির বেশি ইমেইল নয়।'],
                    ['raw', '{content}'],
                    ['button', '{site_name} দেখুন', '{link}'],
                ]]]),

            // ------------------------------------------------------------ product category
            'category_launch' => self::marketing(TemplateCatalog::PRODUCT_CATEGORY, 'New in a category: product launch', ['category', 'product', 'link', 'coupon'],
                ['en' => ['New in {category}: {product}', 'Made for the way you already work.', [
                    ['label', 'New in {category}'],
                    ['h1', 'Meet {product}'],
                    ['p', 'Hi {name}, you have shown interest in our {category} software, so you hear it first: <strong>{product}</strong> is out now.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'See {product}', '{link}'],
                    ['small', 'Questions about the right plan? Reply to this e-mail.'],
                ]], 'bn' => ['{category}-এ নতুন: {product}', 'আপনার কাজের ধরন মাথায় রেখে তৈরি।', [
                    ['label', '{category}-এ নতুন'],
                    ['h1', 'পরিচিত হোন {product}-এর সাথে'],
                    ['p', '{name}, আপনি আমাদের {category} সফটওয়্যারে আগ্রহ দেখিয়েছেন, তাই সবার আগে আপনাকে জানাচ্ছি: <strong>{product}</strong> এখন পাওয়া যাচ্ছে।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', '{product} দেখুন', '{link}'],
                    ['small', 'কোন প্ল্যান ঠিক হবে জানতে এই ইমেইলের উত্তর দিন।'],
                ]]]),
            'category_offer' => self::marketing(TemplateCatalog::PRODUCT_CATEGORY, 'Category offer: discount on a category', ['category', 'link', 'coupon'],
                ['en' => ['Save on all {category} software', 'One code, every product in {category}.', [
                    ['label', '{category} offer'],
                    ['h1', 'Everything in {category}, for less'],
                    ['p', 'Hi {name}, for a short time every product in <strong>{category}</strong> is on offer, new purchases and renewals alike.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'Browse {category}', '{link}'],
                ]], 'bn' => ['{category}-এর সব সফটওয়্যারে ছাড়', 'একটি কোড, {category}-এর সব প্রোডাক্টে।', [
                    ['label', '{category} অফার'],
                    ['h1', '{category}-এর সবকিছু এখন কম দামে'],
                    ['p', '{name}, অল্প সময়ের জন্য <strong>{category}</strong>-এর প্রতিটি প্রোডাক্টে অফার চলছে, নতুন কেনা ও রিনিউ দুটোতেই।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', '{category} দেখুন', '{link}'],
                ]]]),
            'cross_sell' => self::marketing(TemplateCatalog::PRODUCT_CATEGORY, 'Cross-sell: goes well with what they bought', ['product', 'category', 'link', 'coupon'],
                ['en' => ['Goes well with your {product}', 'More from {category} that works with what you have.', [
                    ['label', 'Recommended for you'],
                    ['h1', 'Get more from {product}'],
                    ['p', 'Hi {name}, customers who use {product} often add these from <strong>{category}</strong>. They share your data, so there is nothing to set up twice.'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'See the add-ons', '{link}'],
                ]], 'bn' => ['আপনার {product}-এর সাথে মানানসই', '{category}-এর আরও কিছু, যা আপনার সফটওয়্যারের সাথে কাজ করে।', [
                    ['label', 'আপনার জন্য সাজেশন'],
                    ['h1', '{product} থেকে আরও বেশি পান'],
                    ['p', '{name}, যারা {product} ব্যবহার করেন তারা প্রায়ই <strong>{category}</strong> থেকে এগুলো যোগ করেন। ডেটা একসাথে চলে, তাই দ্বিতীয়বার সেটআপ লাগে না।'],
                    ['raw', '{content}'], ['raw', '{coupon_box}'],
                    ['button', 'অ্যাড-অন দেখুন', '{link}'],
                ]]]),
        ];
    }

    /** @param array{en: array{0:string,1:string,2:array}, bn: array{0:string,1:string,2:array}} $copy subject, preheader, blocks */
    protected static function marketing(string $category, string $label, array $vars, array $copy): array
    {
        $out = ['label' => $label, 'category' => $category, 'vars' => $vars, 'blocks' => ['content', 'coupon_box'],
            'hint' => 'For automations and campaigns: choose it as the design. {content} is the message written there.'];
        foreach (['en', 'bn'] as $l) {
            [$subject, $preheader, $body] = $copy[$l];
            $out[$l] = ['subject' => $subject, 'preheader' => $preheader, 'body' => $body];
        }

        return $out;
    }
}
