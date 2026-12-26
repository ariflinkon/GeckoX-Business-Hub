<?php

namespace App\Services\Templates;

use App\Services\Mail\EmailTemplateLibrary;

/**
 * The ready-made SMS and WhatsApp templates: the same flows (and keys) as the e-mail designs, in English and Bangla.
 *
 * SMS are kept to one SMS each: at most 160 characters in English (GSM-7) and 70 in Bangla (Unicode), placeholders
 * included as typed, with only the message or offer and no opt-in / opt-out line. WhatsApp can say a little more and
 * use *bold*. Placeholders are filled when sending; unknown ones are left out.
 */
class TextTemplateLibrary
{
    /** E-mail-only flows (account security): not offered as texts. */
    public const EMAIL_ONLY = ['verify_email', 'password_reset'];

    /** @return array<string, array{label: string, category: string, vars: list<string>, hint: string}> */
    public static function keys(string $channel): array
    {
        $email = EmailTemplateLibrary::keys();

        return collect(self::content())->map(fn (array $t, string $key) => [
            'label' => $email[$key]['label'] ?? $key,
            'category' => $email[$key]['category'] ?? TemplateCatalog::CUSTOM,
            'vars' => array_values(array_unique([...($email[$key]['vars'] ?? []), ...($t['vars'] ?? [])])),
            'blocks' => [],
            'hint' => $t['hint'] ?? ($channel === 'sms' ? 'One SMS: keep it to the message or offer.' : 'Sent from your own WhatsApp numbers.'),
        ])->all();
    }

    /** The built-in text of one template, or '' when there is none. */
    public static function text(string $channel, string $key, string $locale = 'bn'): string
    {
        $locale = $locale === 'en' ? 'en' : 'bn';

        return (string) (self::content()[$key][$channel === 'whatsapp' ? 'whatsapp' : 'sms'][$locale] ?? '');
    }

    /** @return array<string, array{sms: array{en: string, bn: string}, whatsapp: array{en: string, bn: string}, vars?: list<string>, hint?: string}> */
    protected static function content(): array
    {
        return [
            // ------------------------------------------------------------ order & account
            'order_completed' => [
                'vars' => ['order_number', 'product', 'link'],
                'hint' => 'Use it in an "After a purchase" automation with 0 days: it goes out right after payment.',
                'sms' => [
                    'en' => 'Hi {name}, payment for {product} is received (order {order_number}). Your license and downloads: {link}',
                    'bn' => '{name}, {product}-এর পেমেন্ট পেয়েছি। লাইসেন্স: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, thank you! ✅\nWe have received your payment for *{product}* (order {order_number}).\n\nYour license, downloads and invoice are here: {link}",
                    'bn' => "{name}, ধন্যবাদ! ✅\n*{product}*-এর পেমেন্ট পেয়েছি (অর্ডার {order_number})।\n\nলাইসেন্স, ডাউনলোড ও ইনভয়েস এখানে: {link}",
                ],
            ],
            'account_welcome' => [
                'sms' => [
                    'en' => 'Welcome to {site_name}, {name}! Your account is ready: {link}',
                    'bn' => '{site_name}-এ স্বাগতম, {name}! অ্যাকাউন্ট: {link}',
                ],
                'whatsapp' => [
                    'en' => "Welcome to {site_name}, {name}! 👋\nYour account is ready: software, downloads and support in one place.\n{link}",
                    'bn' => "{site_name}-এ স্বাগতম, {name}! 👋\nআপনার অ্যাকাউন্ট তৈরি: সফটওয়্যার, ডাউনলোড আর সাপোর্ট এক জায়গায়।\n{link}",
                ],
            ],
            'license_expiring' => [
                'vars' => ['link'],
                'hint' => 'Renewal reminder: use it in a "License or subscription ending soon" automation. {link} is the one-click renewal.',
                'sms' => [
                    'en' => '{product} license ends on {date}. Renew in one click: {link}',
                    'bn' => '{product}-এর মেয়াদ শেষ {date}। রিনিউ: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, your *{product}* license ({license}) ends on *{date}*.\nRenew in one click and keep everything running: {link}",
                    'bn' => "{name}, আপনার *{product}* লাইসেন্সের ({license}) মেয়াদ শেষ হবে *{date}*।\nএক ক্লিকে রিনিউ করে সব চালু রাখুন: {link}",
                ],
            ],

            // ------------------------------------------------------------ abandoned checkout
            'cart_reminder_1' => [
                'vars' => ['product', 'plan', 'amount', 'link', 'coupon'],
                'sms' => [
                    'en' => '{name}, your {product} order is saved. Finish it in one click: {link}',
                    'bn' => '{name}, {product}-এর অর্ডার সেভ আছে। শেষ করুন: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, your *{product}* order ({plan}) is saved.\nFinish it in one click, right where you left off: {link}",
                    'bn' => "{name}, আপনার *{product}* ({plan})-এর অর্ডার সেভ আছে।\nযেখানে ছিলেন সেখান থেকে এক ক্লিকে শেষ করুন: {link}",
                ],
            ],
            'cart_reminder_2' => [
                'vars' => ['product', 'plan', 'amount', 'link', 'coupon'],
                'sms' => [
                    'en' => 'Questions about {product}? Call or WhatsApp us. Your saved order: {link}',
                    'bn' => '{product} নিয়ে প্রশ্ন? কল বা WhatsApp করুন। অর্ডার: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, not sure about *{product}*? Reply here and a real person will help, in Bangla or English.\nYour order ({amount}) is still saved: {link}",
                    'bn' => "{name}, *{product}* নিয়ে দ্বিধা আছে? এখানেই উত্তর দিন, একজন মানুষ বাংলা বা ইংরেজিতে সাহায্য করবেন।\nআপনার অর্ডার ({amount}) এখনো সেভ আছে: {link}",
                ],
            ],
            'cart_reminder_3' => [
                'vars' => ['product', 'plan', 'amount', 'link', 'coupon'],
                'sms' => [
                    'en' => 'Last reminder: your {product} order is saved for a short time only. {link}',
                    'bn' => 'শেষ রিমাইন্ডার: {product}-এর অর্ডার। {link}',
                ],
                'whatsapp' => [
                    'en' => "Last reminder about your *{product}* order, {name}.\nIt stays saved for a few more days. Use code *{coupon}* if you have it: {link}",
                    'bn' => "{name}, *{product}*-এর অর্ডার নিয়ে শেষ রিমাইন্ডার।\nআর কয়েক দিন সেভ থাকবে। কোড থাকলে *{coupon}* ব্যবহার করুন: {link}",
                ],
            ],

            // ------------------------------------------------------------ product flow: trials & licenses
            'trial_started' => [
                'sms' => [
                    'en' => 'Your {product} trial is ready, {name}. It runs until {date}. Get started: {link}',
                    'bn' => '{name}, {product} ট্রায়াল চালু, চলবে {date} পর্যন্ত। {link}',
                ],
                'whatsapp' => [
                    'en' => "Your *{product}* trial is ready, {name}! 🚀\nIt runs until {date}. Install, add a few of your own records and open the reports.\nNeed help? Just reply. {link}",
                    'bn' => "{name}, আপনার *{product}* ট্রায়াল চালু! 🚀\nচলবে {date} পর্যন্ত। ইনস্টল করে নিজের কিছু রেকর্ড যোগ করুন, তারপর রিপোর্ট দেখুন।\nসাহায্য লাগলে উত্তর দিন। {link}",
                ],
            ],
            'trial_expiring' => [
                'sms' => [
                    'en' => '{days} days left on your {product} trial. Upgrade and keep your setup: {link}',
                    'bn' => '{product} ট্রায়ালের আর {days} দিন। আপগ্রেড: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, *{days} days* left on your {product} trial (ends {date}).\nUpgrade now and everything you set up keeps working: {link}",
                    'bn' => "{name}, {product} ট্রায়ালের আর *{days} দিন* বাকি ({date})।\nএখনই আপগ্রেড করলে যা সেটআপ করেছেন সব চালু থাকবে: {link}",
                ],
            ],
            'trial_expired' => [
                'sms' => [
                    'en' => 'Your {product} trial has ended. Your data is safe, upgrade to carry on: {link}',
                    'bn' => '{product} ট্রায়াল শেষ। ডেটা আছে, আপগ্রেড করুন: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, your *{product}* trial ended on {date}.\nYour data is still here: upgrade and carry on where you stopped. {link}",
                    'bn' => "{name}, *{product}* ট্রায়াল শেষ হয়েছে {date}।\nআপনার ডেটা আছে: আপগ্রেড করে যেখানে থেমেছিলেন সেখান থেকে চালিয়ে যান। {link}",
                ],
            ],
            'license_expiring_soon' => [
                'sms' => [
                    'en' => '{product} license ends in {days} days ({date}). Renew now: {link}',
                    'bn' => '{product} লাইসেন্স শেষ {days} দিনে। রিনিউ: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, your *{product}* license ends in *{days} days* ({date}).\nRenew early: the new time is added on top, so nothing is lost. {link}",
                    'bn' => "{name}, আপনার *{product}* লাইসেন্স *{days} দিনে* শেষ হবে ({date})।\nআগে রিনিউ করলেও বাকি দিনের সাথে নতুন মেয়াদ যোগ হয়। {link}",
                ],
            ],
            'license_expired' => [
                'sms' => [
                    'en' => 'Your {product} license has ended. Renew to keep it running: {link}',
                    'bn' => '{product} লাইসেন্সের মেয়াদ শেষ। রিনিউ করুন: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, your *{product}* license ended on {date}.\nRenew in a minute and your software works again: {link}",
                    'bn' => "{name}, আপনার *{product}* লাইসেন্সের মেয়াদ শেষ হয়েছে {date}।\nএক মিনিটে রিনিউ করুন, সফটওয়্যার আবার চালু হবে: {link}",
                ],
            ],

            // ------------------------------------------------------------ customer flow
            'onboarding' => [
                'sms' => [
                    'en' => 'Thanks for buying {product}, {name}! Setup guide and support: {link}',
                    'bn' => '{product} কেনার জন্য ধন্যবাদ! সেটআপ গাইড: {link}',
                ],
                'whatsapp' => [
                    'en' => "Thanks for choosing *{product}*, {name}! 🙌\nHere is the quick setup guide: {link}\nStuck anywhere? Reply here and we will help.",
                    'bn' => "*{product}* বেছে নেওয়ার জন্য ধন্যবাদ, {name}! 🙌\nদ্রুত সেটআপ গাইড: {link}\nকোথাও আটকে গেলে এখানেই উত্তর দিন।",
                ],
            ],
            'review_request' => [
                'sms' => [
                    'en' => 'How is {product} working for you, {name}? A quick review helps a lot: {link}',
                    'bn' => '{product} কেমন লাগছে? একটি রিভিউ দিন: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, how is *{product}* working for you?\nA short review helps other businesses choose, and helps us improve. ⭐ {link}",
                    'bn' => "{name}, *{product}* কেমন কাজ করছে?\nছোট একটি রিভিউ অন্যদের বেছে নিতে আর আমাদের উন্নতিতে সাহায্য করে। ⭐ {link}",
                ],
            ],
            'win_back' => [
                'sms' => [
                    'en' => 'We miss you, {name}! See what is new at {site_name}: {link}',
                    'bn' => '{name}, অনেক দিন দেখা নেই! নতুন কী এসেছে: {link}',
                ],
                'whatsapp' => [
                    'en' => "It has been a while, {name}! 👋\nWe have added new features and products since your last visit. Take a look: {link}",
                    'bn' => "অনেক দিন দেখা নেই, {name}! 👋\nআপনার শেষ ভিজিটের পর নতুন ফিচার ও প্রোডাক্ট এসেছে। দেখে নিন: {link}",
                ],
            ],
            'newsletter_welcome' => [
                'sms' => [
                    'en' => 'Thanks for joining {site_name}, {name}! Practical tips and early offers are on the way: {link}',
                    'bn' => '{site_name}-এ যোগ দেওয়ার জন্য ধন্যবাদ, {name}! {link}',
                ],
                'whatsapp' => [
                    'en' => "Thanks for joining {site_name}, {name}! 🎉\nExpect practical tips on software and selling online, and offers before anyone else. {link}",
                    'bn' => "{site_name}-এ যোগ দেওয়ার জন্য ধন্যবাদ, {name}! 🎉\nসফটওয়্যার ও অনলাইনে বিক্রির কাজের টিপস আর অফারের আগাম খবর পাবেন। {link}",
                ],
            ],

            // ------------------------------------------------------------ marketing funnel
            'lead_follow_up' => [
                'sms' => [
                    'en' => 'Hi {name}, thanks for your enquiry. Can we help you decide? Reply or visit {link}',
                    'bn' => '{name}, জিজ্ঞাসার জন্য ধন্যবাদ। সাহায্য লাগলে: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, thanks for getting in touch with {site_name}.\nDo you have any questions we can answer, or shall we set up a quick call? {link}",
                    'bn' => "{name}, {site_name}-এ যোগাযোগের জন্য ধন্যবাদ।\nকোনো প্রশ্ন থাকলে জানান, নাকি ছোট একটি কল সেট করব? {link}",
                ],
            ],
            'quote_follow_up' => [
                'sms' => [
                    'en' => 'Hi {name}, quotation {quote_number} is ready for you. View and accept: {link}',
                    'bn' => '{name}, কোটেশন {quote_number} তৈরি। দেখুন: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, just checking in on quotation *{quote_number}*.\nYou can view and accept it here: {link}\nHappy to adjust anything, just reply.",
                    'bn' => "{name}, কোটেশন *{quote_number}* নিয়ে খোঁজ নিচ্ছি।\nএখানে দেখে গ্রহণ করতে পারেন: {link}\nকিছু বদলাতে চাইলে উত্তর দিন।",
                ],
            ],
            'promo_coupon' => [
                'sms' => [
                    'en' => 'Special offer, {name}: use code {coupon} at checkout. Shop now: {link}',
                    'bn' => '{name}, বিশেষ অফার! কোড {coupon} দিন: {link}',
                ],
                'whatsapp' => [
                    'en' => "A special offer for you, {name}! 🎁\nUse code *{coupon}* at checkout, for new purchases and renewals.\nShop now: {link}",
                    'bn' => "{name}, আপনার জন্য বিশেষ অফার! 🎁\nচেকআউটে *{coupon}* কোড দিন, নতুন কেনা ও রিনিউ দুটোতেই।\nএখনই কিনুন: {link}",
                ],
            ],

            // ------------------------------------------------------------ product category
            'category_launch' => [
                'sms' => [
                    'en' => 'New in {category}: {product} is out now. Take a look: {link}',
                    'bn' => '{category}-এ নতুন: {product}। দেখুন: {link}',
                ],
                'whatsapp' => [
                    'en' => "New in {category}: *{product}* is out now! ✨\nYou hear it first, {name}. Take a look: {link}",
                    'bn' => "{category}-এ নতুন: *{product}* এখন পাওয়া যাচ্ছে! ✨\n{name}, সবার আগে আপনাকে জানাচ্ছি। দেখুন: {link}",
                ],
            ],
            'category_offer' => [
                'sms' => [
                    'en' => 'Offer on all {category} software, {name}. Use code {coupon}: {link}',
                    'bn' => '{category}-এর সব সফটওয়্যারে অফার! কোড {coupon}: {link}',
                ],
                'whatsapp' => [
                    'en' => "Everything in *{category}* is on offer, {name}! 🏷️\nUse code *{coupon}* on any product in the category: {link}",
                    'bn' => "*{category}*-এর সবকিছুতে অফার চলছে, {name}! 🏷️\nক্যাটাগরির যেকোনো প্রোডাক্টে *{coupon}* কোড দিন: {link}",
                ],
            ],
            'cross_sell' => [
                'sms' => [
                    'en' => 'Using {product}? These {category} add-ons work with it: {link}',
                    'bn' => '{product}-এর সাথে মানানসই {category}: {link}',
                ],
                'whatsapp' => [
                    'en' => "Hi {name}, customers who use *{product}* often add these from {category}.\nThey share your data, so nothing to set up twice: {link}",
                    'bn' => "{name}, যারা *{product}* ব্যবহার করেন তারা প্রায়ই {category} থেকে এগুলো যোগ করেন।\nডেটা একসাথে চলে, দ্বিতীয়বার সেটআপ লাগে না: {link}",
                ],
            ],
        ];
    }
}
