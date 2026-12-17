<?php

return [
    // URL path of the admin panel (geckox.net/panel). A folder named admin/ already exists on the server for admin.geckox.net.
    'admin_path' => env('ADMIN_PATH', 'panel'),

    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'currency' => 'USD'],
        'bn' => ['name' => 'Bangla', 'native' => 'বাংলা', 'currency' => 'BDT'],
    ],

    'divisions' => [
        'studio' => ['en' => 'GeckoX Studio', 'bn' => 'GeckoX স্টুডিও'],
        'technology' => ['en' => 'GeckoX Technology', 'bn' => 'GeckoX টেকনোলজি'],
    ],

    // Curated Google Fonts that render well; selectable in Admin → Appearance.
    'fonts' => [
        // Self-hosted on save (App\Services\FontKit), so the choice costs no third-party request.
        'display_en' => ['Outfit', 'Geist', 'Plus Jakarta Sans', 'Manrope', 'Inter', 'Bricolage Grotesque', 'Space Grotesk', 'Sora', 'DM Sans', 'Instrument Sans'],
        'body_en' => ['Outfit', 'Geist', 'Inter', 'Plus Jakarta Sans', 'Manrope', 'DM Sans', 'Instrument Sans', 'Public Sans', 'Figtree'],
        'display_bn' => ['Anek Bangla', 'Noto Sans Bengali', 'Noto Serif Bengali', 'Baloo Da 2', 'Tiro Bangla', 'Galada', 'Mina'],
        'body_bn' => ['Noto Sans Bengali', 'Anek Bangla', 'Noto Serif Bengali', 'Baloo Da 2', 'Tiro Bangla'],
    ],

    // Daily exchange rate for dollar prices (App\Services\UsdRate). Sources are tried in order: free, no key,
    // updated at least daily. A rate outside min-max is ignored; a daily change above max_jump (15%) waits
    // for the admin's "Update USD rate now" so a bad feed never reprices the shop overnight.
    'usd_rate' => [
        'sources' => [
            'open.er-api.com' => ['url' => 'https://open.er-api.com/v6/latest/USD', 'path' => 'rates.BDT', 'inr_path' => 'rates.INR'],
            'currency-api' => ['url' => 'https://latest.currency-api.pages.dev/v1/currencies/usd.json', 'path' => 'usd.bdt', 'inr_path' => 'usd.inr'],
            'currency-api (jsDelivr)' => ['url' => 'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@latest/v1/currencies/usd.json', 'path' => 'usd.bdt', 'inr_path' => 'usd.inr'],
        ],
        // Sane range for Taka per Indian Rupee (the INR rate is derived from the same source as the dollar rate).
        'inr_min' => 0.5,
        'inr_max' => 5,
        'min' => 50,
        'max' => 500,
        'max_jump' => 0.15,
    ],

    'defaults' => [
        'general' => [
            'timezone' => 'Asia/Dhaka',     // business hours, reminders and quiet hours use this
            'site_name' => ['en' => 'GeckoX', 'bn' => 'GeckoX'],
            'tagline' => ['en' => 'Marketing that sells. Software that works.', 'bn' => 'যে মার্কেটিং বিক্রি বাড়ায়, যে সফটওয়্যার কাজ করে।'],
            'logo' => null,
            'logo_dark' => null,
            'favicon' => null,
            'email' => 'hello@geckox.net',
            'support_email' => 'support@geckox.net',
            'phone' => '+880 1590-152757',
            'whatsapp' => null,
            'messenger' => null,
            'address' => ['en' => '40/5 Gohalikandi, Mymensingh Sadar, Mymensingh, Bangladesh', 'bn' => '৪০/৫ গোহালিকান্দি, ময়মনসিংহ সদর, ময়মনসিংহ, বাংলাদেশ'],
            // Structured address for search engines (LocalBusiness schema) and the footer map link.
            'street' => '40/5 Gohalikandi',
            'city' => 'Mymensingh',
            'region' => 'Mymensingh Division',
            'postal_code' => null,
            'map_url' => null,
            'legal_name' => 'GeckoX Technology',
            'trade_license_no' => '2026-03445',
            'trade_license_authority' => ['en' => 'Mymensingh City Corporation', 'bn' => 'ময়মনসিংহ সিটি কর্পোরেশন'],
            'trade_license_valid_until' => '2027-06-30',
            'office_hours' => ['en' => 'Sat–Thu, 10:00–19:00 (GMT+6)', 'bn' => 'শনি–বৃহস্পতি, সকাল ১০টা–সন্ধ্যা ৭টা'],
            // Machine-readable hours for search engines (Google Business-style opening hours).
            'open_days' => ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday'],
            'opens' => '10:00',
            'closes' => '19:00',
            'latitude' => null,
            'longitude' => null,
            'socials' => [],
            'company_reg' => null,
            'basis_member' => null,
            'footer_note' => ['en' => 'GeckoX Studio and GeckoX Technology are divisions of GeckoX.', 'bn' => 'GeckoX স্টুডিও এবং GeckoX টেকনোলজি, GeckoX-এর দুটি বিভাগ।'],
            'announcement' => ['en' => null, 'bn' => null],
            'announcement_url' => null,
            'show_chat_button' => true,
        ],
        'theme' => [
            // Black and white with the brand greens (ajl, 2026-12-01): Pine and Leaf carry the deep-green bands,
            // Spark the highlights, Cloud the alternate sections. The top of the page stays plain white (or black).
            'primary' => '#2A4E45',
            'primary_ink' => '#FFFFFF',
            'accent' => '#D8FF85',
            'ink' => '#0B0D0C',
            'paper' => '#FFFFFF',
            'surface' => '#F7F9F2',
            'muted' => '#5A625F',
            'line' => '#E5E8E3',
            'dark' => '#0A211F',
            'deep' => '#2A4E45',
            'night' => '#0A0B0B',
            'night_ink' => '#F4F6F2',
            'live' => '#22C55E',
            'hero_bg' => '#2A4E45',          // product and service page tops
            'studio' => '#D8FF85',
            'technology' => '#2A4E45',
            'radius' => 'soft',
            'width' => 'wide',
            'font_display_en' => 'Outfit',
            'font_body_en' => 'Outfit',
            'font_display_bn' => 'Anek Bangla',
            'font_body_bn' => 'Noto Sans Bengali',
            'font_faces' => null,            // @font-face rules for the self-hosted files (built on save)
            'font_preload' => [],
            'font_families' => [],
            'custom_css' => null,
        ],
        'locale' => [
            'default' => 'en',
            'geo_detect' => true,
            'country_locales' => ['BD' => 'bn'],
            'geo_provider' => 'https://ipwho.is/{ip}?fields=country_code',
            'bangla_digits' => true,
        ],
        'tracking' => [
            'delay_ms' => 3500,
            'meta_pixel_id' => null,
            'meta_capi_token' => null,
            'meta_test_event_code' => null,
            'ga4_id' => null,
            'ga4_api_secret' => null,
            'gtm_id' => null,
            'google_ads_id' => null,
            'google_ads_purchase_label' => null,
            'google_ads_lead_label' => null,
            'tiktok_pixel_id' => null,
            'tiktok_events_token' => null,
            'head_code' => null,
            'body_code' => null,
        ],
        'recovery' => [
            'enabled' => false,
            'lost_after_days' => 7,
            'steps' => [
                [
                    'after_minutes' => 60, 'email' => true, 'sms' => false, 'whatsapp' => false, 'coupon' => null,
                    'subject' => ['en' => 'Your {product} order is saved', 'bn' => '{product}-এর অর্ডারটি সেভ করা আছে'],
                    'text' => ['en' => "Hi {name}, you started an order for {product} ({plan}) but did not finish it. Everything you typed is saved, so it takes one click to continue.\n\nIf something stopped you, such as the payment or a question about the plan, just reply to this e-mail.", 'bn' => "{name}, আপনি {product} ({plan})-এর অর্ডার শুরু করেছিলেন কিন্তু শেষ করেননি। যা লিখেছিলেন সব সেভ আছে, এক ক্লিকেই আবার শুরু করতে পারবেন।\n\nপেমেন্ট বা প্ল্যান নিয়ে কোনো সমস্যা হলে এই ইমেইলের উত্তর দিন।"],
                    'sms_text' => ['en' => '{product}: your order is saved. Finish it here: {link}', 'bn' => '{product}: আপনার অর্ডার সেভ আছে। এখানে শেষ করুন: {link}'],
                ],
                [
                    'after_minutes' => 1440, 'email' => true, 'sms' => true, 'whatsapp' => false, 'coupon' => null,
                    'subject' => ['en' => 'Questions about {product}?', 'bn' => '{product} নিয়ে কোনো প্রশ্ন আছে?'],
                    'text' => ['en' => "Hi {name}, if you are not sure which plan fits, call or WhatsApp us and a real person will help, in Bangla or English.\n\nYour order for {product} ({plan}, {amount}) is still saved.", 'bn' => "{name}, কোন প্ল্যানটা আপনার জন্য ঠিক তা নিয়ে দ্বিধা থাকলে ফোন বা WhatsApp করুন, একজন মানুষ বাংলা বা ইংরেজিতে সাহায্য করবেন।\n\n{product} ({plan}, {amount})-এর অর্ডারটি এখনো সেভ আছে।"],
                    'sms_text' => ['en' => 'Questions about {product}? Call or WhatsApp us. Your order: {link}', 'bn' => '{product} নিয়ে প্রশ্ন থাকলে ফোন বা WhatsApp করুন। আপনার অর্ডার: {link}'],
                ],
                [
                    'after_minutes' => 4320, 'email' => true, 'sms' => false, 'whatsapp' => false, 'coupon' => null,
                    'subject' => ['en' => 'Last reminder about your {product} order', 'bn' => '{product}-এর অর্ডার নিয়ে শেষ রিমাইন্ডার'],
                    'text' => ['en' => 'Hi {name}, this is our last note about your {product} order. We keep it saved for a few more days; after that you can always start a new one.', 'bn' => '{name}, {product}-এর অর্ডার নিয়ে এটাই আমাদের শেষ বার্তা। আরও কয়েক দিন অর্ডারটি সেভ থাকবে; এরপরও চাইলে নতুন করে অর্ডার করতে পারবেন।'],
                    'sms_text' => ['en' => '', 'bn' => ''],
                ],
            ],
        ],
        'payment' => [
            'eps_enabled' => false,
            'eps_sandbox' => true,
            'eps_merchant_id' => null,
            'eps_store_id' => null,
            'eps_username' => null,
            'eps_password' => null,
            'eps_hash_key' => null,
            'eps_sandbox_url' => 'https://sandboxpgapi.eps.com.bd',
            'eps_live_url' => 'https://pgapi.eps.com.bd',
            'manual_enabled' => true,
            'manual_methods' => [
                ['name' => 'bKash', 'number' => '01XXXXXXXXX', 'account_type' => 'Merchant', 'instructions' => ['en' => 'Use "Payment" from the bKash app, then enter the Transaction ID below.', 'bn' => 'bKash অ্যাপ থেকে "Payment" অপশনে টাকা পাঠিয়ে নিচে Transaction ID দিন।']],
                ['name' => 'Nagad', 'number' => '01XXXXXXXXX', 'account_type' => 'Merchant', 'instructions' => ['en' => 'Send the exact amount, then enter the Transaction ID below.', 'bn' => 'সঠিক পরিমাণ টাকা পাঠিয়ে নিচে Transaction ID দিন।']],
            ],
            'usd_enabled' => true,
            // Taka per US dollar, for plans without their own USD price (0 = show those plans in Taka only).
            'usd_rate' => 122,
            'usd_auto' => true,              // update usd_rate from the market every morning (see usd_rate below)
            'usd_rate_adjust' => 0,          // ৳ added to (or, if negative, taken from) the market rate
            'usd_round' => 'whole',          // whole ($39) | 99 ($38.99)
            // Indian Rupees: visitors in India see ₹ (a plan's own ₹ price, else Taka converted with this rate).
            'inr_enabled' => true,
            'inr_rate' => 1.4,               // Taka per ₹1; updated with the dollar rate every morning when usd_auto is on
            'inr_round' => 'whole',          // whole (₹999) | 9 (rounded up to end in 9: ₹1,299)
            // Unpaid online orders are cancelled after this many minutes (like WooCommerce's "Hold stock"); 0 = never.
            'unpaid_timeout_minutes' => 60,
            // Keep a customer's first purchase price for their renewals, even after the public price goes up.
            'grandfather_renewals' => false,
            'quote_valid_days' => 14,
            'quote_deposit' => 50,
            'quote_vat' => 0,
            'quote_terms' => [
                'en' => "1. Work starts once the advance is received.\n2. Two rounds of revisions are included. Further changes are quoted separately.\n3. Delivery dates are agreed at the kickoff call and depend on receiving your content and feedback on time.\n4. Prices are in Bangladeshi Taka. Payments for work already done are not refundable.\n5. Source files and full ownership pass to you once the final payment is made.",
                'bn' => "১. অগ্রিম পাওয়ার পর কাজ শুরু হবে।\n২. দুই দফা সংশোধন দামের মধ্যে আছে। এর বেশি পরিবর্তনের জন্য আলাদা দর দেওয়া হবে।\n৩. ডেলিভারির তারিখ কাজ শুরুর মিটিংয়ে ঠিক হবে, এবং তা সময়মতো আপনার কনটেন্ট ও মতামত পাওয়ার ওপর নির্ভর করবে।\n৪. সব দাম বাংলাদেশি টাকায়। যে কাজ হয়ে গেছে তার পরিশোধিত টাকা ফেরতযোগ্য নয়।\n৫. শেষ পেমেন্টের পর সোর্স ফাইল ও পূর্ণ মালিকানা আপনার কাছে হস্তান্তর করা হবে।",
            ],
            'footer_badge' => true,         // EPS payment-methods banner in the footer
            'footer_badge_style' => 'dark', // dark (sits on the deep-green footer) | light (white card)
        ],
        // Admin → Settings → Checkout form. Name, phone, e-mail and password are always asked; these are optional extras.
        'checkout' => [
            'title' => ['en' => 'About your business', 'bn' => 'আপনার ব্যবসার তথ্য'],
            'collapsed' => false,      // true: the extra fields sit behind "Add business details"
            'eps_trust' => [
                'en' => 'Pay securely through EPS (Easy Payment System), a Bangladesh Bank licensed payment service. bKash, Nagad, Rocket, Visa, Mastercard, Amex and internet banking all work. Your card or wallet PIN goes only to EPS and your bank, never to us.',
                'bn' => 'EPS (Easy Payment System)-এর মাধ্যমে নিরাপদে পেমেন্ট করুন, এটি বাংলাদেশ ব্যাংকের লাইসেন্সপ্রাপ্ত পেমেন্ট সার্ভিস। bKash, Nagad, Rocket, Visa, Mastercard, Amex ও ইন্টারনেট ব্যাংকিং সবই চলে। কার্ড বা ওয়ালেটের পিন শুধু EPS ও আপনার ব্যাংকের কাছে যায়, আমাদের কাছে কখনও না।',
            ],
            'fields' => [
                ['key' => 'company', 'label' => ['en' => 'Business name', 'bn' => 'ব্যবসার নাম'], 'type' => 'text', 'placeholder' => ['en' => 'e.g. Rahman Pharmacy', 'bn' => 'যেমন: রহমান ফার্মেসি'], 'enabled' => true, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'domain', 'label' => ['en' => 'Website or domain', 'bn' => 'ওয়েবসাইট বা ডোমেইন'], 'type' => 'url', 'placeholder' => ['en' => 'example.com', 'bn' => 'example.com'], 'enabled' => true, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'business_type', 'label' => ['en' => 'Type of business', 'bn' => 'ব্যবসার ধরন'], 'type' => 'select', 'options' => ['en' => "Retail shop\nPharmacy\nGrocery / super shop\nRestaurant\nGarments / factory\nE-commerce\nEducation\nHealthcare\nAgency / services\nOther", 'bn' => "খুচরা দোকান\nফার্মেসি\nমুদি / সুপার শপ\nরেস্টুরেন্ট\nগার্মেন্টস / কারখানা\nই-কমার্স\nশিক্ষা প্রতিষ্ঠান\nস্বাস্থ্যসেবা\nএজেন্সি / সার্ভিস\nঅন্যান্য"], 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'users', 'label' => ['en' => 'How many people will use it?', 'bn' => 'কতজন ব্যবহার করবেন?'], 'type' => 'number', 'enabled' => false, 'required' => false, 'for' => 'software', 'wide' => false],
                ['key' => 'branches', 'label' => ['en' => 'Number of branches', 'bn' => 'শাখার সংখ্যা'], 'type' => 'number', 'enabled' => false, 'required' => false, 'for' => 'software', 'wide' => false],
                ['key' => 'whatsapp', 'label' => ['en' => 'WhatsApp number', 'bn' => 'হোয়াটসঅ্যাপ নম্বর'], 'type' => 'tel', 'placeholder' => ['en' => '01XXXXXXXXX', 'bn' => '01XXXXXXXXX'], 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'bin', 'label' => ['en' => 'VAT / BIN number (for the invoice)', 'bn' => 'ভ্যাট / BIN নম্বর (ইনভয়েসের জন্য)'], 'type' => 'text', 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'district', 'label' => ['en' => 'District', 'bn' => 'জেলা'], 'type' => 'text', 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'address', 'label' => ['en' => 'Business address', 'bn' => 'ব্যবসার ঠিকানা'], 'type' => 'textarea', 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => true],
                ['key' => 'referral', 'label' => ['en' => 'How did you hear about us?', 'bn' => 'আমাদের কথা কীভাবে জানলেন?'], 'type' => 'select', 'options' => ['en' => "Facebook\nGoogle search\nYouTube\nA friend or client\nOther", 'bn' => "ফেসবুক\nগুগল সার্চ\nইউটিউব\nবন্ধু বা ক্লায়েন্ট\nঅন্যান্য"], 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => false],
                ['key' => 'notes', 'label' => ['en' => 'Anything we should know?', 'bn' => 'আর কিছু জানাতে চান?'], 'type' => 'textarea', 'enabled' => false, 'required' => false, 'for' => 'all', 'wide' => true],
            ],
        ],
        'license' => [
            'enabled' => false,
            // store  = the License Panel 2.0 "geckox.net Store API" (customers, licenses, renewals, portal, webhooks)
            // geckox = the older signed shop integration (same protocol as its WooCommerce plugin)
            // generic = any REST API, configured with a JSON template below
            'driver' => 'store',
            // Renewal reminder e-mails before a fixed-period license or subscription ends (SMS days are in the SMS settings).
            'renew_email' => true,
            'renew_days' => '14,3',
            'renew_subject' => ['en' => 'Your {product} license ends on {date}', 'bn' => 'আপনার {product} লাইসেন্সের মেয়াদ {date} তারিখে শেষ হবে'],
            'renew_text' => [
                'en' => 'Your {product} license ({license}) ends on {date}. Renew before then so the software keeps working without a break. The new period is added to the current end date, so you lose no days by renewing early.',
                'bn' => 'আপনার {product} লাইসেন্সের ({license}) মেয়াদ {date} তারিখে শেষ হবে। সফটওয়্যার যাতে বিরতি ছাড়াই চলে, তার আগেই রিনিউ করুন। নতুন মেয়াদ বর্তমান শেষ তারিখের পর থেকে যোগ হয়, তাই আগে রিনিউ করলেও কোনো দিন নষ্ট হয় না।',
            ],
            'base_url' => 'https://license.geckox.net',
            'shop_path' => '/api/v1/integrations/woocommerce',
            'shop_secret' => null,
            'order_prefix' => 'WEB-',
            'api_key' => null,
            'auth_style' => 'bearer', // bearer | header | query
            'auth_header' => 'X-API-KEY',
            'issue_method' => 'POST',
            'issue_path' => '/api/licenses',
            'issue_template' => "{\n  \"product\": \"{{product_code}}\",\n  \"plan\": \"{{plan_code}}\",\n  \"customer_name\": \"{{customer_name}}\",\n  \"customer_email\": \"{{email}}\",\n  \"customer_phone\": \"{{phone}}\",\n  \"duration_days\": \"{{duration_days}}\",\n  \"order_id\": \"{{order_number}}\"\n}",
            'key_path' => 'data.license_key',
            'expiry_path' => 'data.expires_at',
            'status_path' => 'data.status',
            'portal_url' => 'https://license.geckox.net/portal/',
            'store_key_id' => null,
            'store_secret_enc' => null,     // encrypted with APP_KEY
            'webhook_secret_enc' => null,   // encrypted with APP_KEY
            'license_refresh_minutes' => 10,  // portal re-reads a customer's licenses when the local copy is older
            'device_refresh_minutes' => 2,    // license page re-reads devices when older
            'retry_after_minutes' => 5,       // paid orders whose license failed are retried after this
            'retry_for_days' => 3,
            'auto_sync_catalog' => true,
            'sso_enabled' => true,          // staff get a one-click button to the License Panel admin
            'sso_in_enabled' => true,       // and the License Panel may sign staff in here with one click
        ],
        'seo' => [
            'page_cache_minutes' => 60,
            'title_suffix' => ' — GeckoX',
            'description' => ['en' => 'GeckoX Studio runs performance marketing on Meta, Google and TikTok. GeckoX Technology builds websites, apps and subscription software.', 'bn' => 'GeckoX স্টুডিও Meta, Google ও TikTok-এ পারফরম্যান্স মার্কেটিং চালায়। GeckoX টেকনোলজি ওয়েবসাইট, অ্যাপ ও সাবস্ক্রিপশন সফটওয়্যার তৈরি করে।'],
            // Search descriptions for the list pages that are not editable pages (Products, Services, Work, Journal, Careers).
            'index_descriptions' => [
                'products' => ['en' => 'Software for shops, pharmacies, schools and businesses in Bangladesh. Buy online, get your license by e-mail and manage it from your account.', 'bn' => 'বাংলাদেশের দোকান, ফার্মেসি, স্কুল ও ব্যবসার জন্য সফটওয়্যার। অনলাইনে কিনুন, ইমেইলে লাইসেন্স পান, আর নিজের অ্যাকাউন্ট থেকে পরিচালনা করুন।'],
                'services' => ['en' => 'Performance marketing, websites, apps, design and automation from GeckoX in Mymensingh, for businesses across Bangladesh.', 'bn' => 'ময়মনসিংহ থেকে সারা বাংলাদেশের ব্যবসার জন্য GeckoX-এর পারফরম্যান্স মার্কেটিং, ওয়েবসাইট, অ্যাপ, ডিজাইন ও অটোমেশন সেবা।'],
                'work' => ['en' => 'Selected projects from GeckoX Studio and GeckoX Technology: what the client needed, what we did, and what changed.', 'bn' => 'GeckoX স্টুডিও ও টেকনোলজির বাছাই করা কাজ: ক্লায়েন্টের কী দরকার ছিল, আমরা কী করেছি, আর কী বদলেছে।'],
                'blog' => ['en' => 'Practical guides on ads, tracking, websites and selling online, written by the GeckoX team.', 'bn' => 'বিজ্ঞাপন, ট্র্যাকিং, ওয়েবসাইট আর অনলাইনে বিক্রি নিয়ে GeckoX টিমের লেখা কাজের গাইড।'],
                'careers' => ['en' => 'Open positions at GeckoX in Mymensingh. Join our marketing and technology teams.', 'bn' => 'ময়মনসিংহে GeckoX-এ খালি পদ। আমাদের মার্কেটিং ও টেকনোলজি দলে যোগ দিন।'],
            ],
            'og_image' => null,
            'twitter_handle' => null,       // e.g. @geckox, for X/Twitter cards
            'google_verification' => null,
            'bing_verification' => null,
            'noindex' => false,
        ],
        // Campaign and automation e-mail (Outreach → Settings → Email).
        'marketing' => [
            'provider' => 'smtp',            // smtp (= same as order e-mail) | mailbox | php | providers
            'quiet_from' => null,            // no campaign or automation e-mails between these times (empty = any time)
            'quiet_to' => null,
            'fallback' => null,              // used when the main choice is at its limit
            'from_email' => null,            // empty = the order e-mail From address
            'from_name' => null,
            'reply_to' => null,
            // The website's own server (mailbox / PHP mail): Hostinger allows 1,000–3,000 a day; leave room for order e-mails.
            'smtp_per_minute' => 10,
            'smtp_per_day' => 700,
            'track_opens' => true,
            'track_clicks' => true,
            'checkout_opt_in' => true,       // show "send me offers" on the order form (unticked)
        ],
        // E-mail setup (Outreach → Settings → Email). API keys and the mailbox password are saved encrypted (*_enc).
        'mail' => [
            'driver' => null,                // smtp | php | providers | env (empty = from the old "mailer" switch)
            'providers' => [],               // per provider: enabled, priority, daily_limit, monthly_limit, contact_limit
            'admin_email' => 'hello@geckox.net',
            'notify_leads' => true,
            'notify_orders' => true,
            'welcome_email' => true,         // instant "your account is ready" e-mail after sign-up
            'require_verification' => false, // new accounts must confirm their e-mail before using the portal
            'template_theme' => 'light',     // light | dark: the look of the built-in e-mail templates
        ],
        // One-click sign up / sign in. Ids and secrets are entered in Admin → Settings → Sign-in (secrets encrypted) or .env.
        'auth' => [
            'google_enabled' => false,
            'google_client_id' => null,
            'google_secret_enc' => null,
            'facebook_enabled' => false,
            'facebook_client_id' => null,
            'facebook_secret_enc' => null,
        ],
        // Own SMS gateway (Android phones with a SIM), for promotional SMS. Never used for sign-up / sign-in codes.
        // See docs/sms-gateway-api.md.
        'sms' => [
            'enabled' => false,
            'poll_seconds' => 20,
            'heartbeat_seconds' => 300,
            'send_gap_ms' => 3000,           // pause between two SMS on the same phone
            'claim_batch' => 5,
            'claim_timeout_minutes' => 10,   // a claimed SMS goes back to the queue when the phone does not report
            'max_attempts' => 3,
            'ttl_hours' => 48,
            'pairing_minutes' => 15,
            'default_per_minute' => 6,
            'default_per_day' => 200,
            'whatsapp_enabled' => false,
            'whatsapp_per_minute' => 3,
            'whatsapp_per_day' => 100,
            'quiet_from' => '21:00',         // no marketing SMS between these times
            'quiet_to' => '09:00',
            'whatsapp_quiet_from' => '21:00', // WhatsApp has its own quiet hours
            'whatsapp_quiet_to' => '09:00',
            'stop_keywords' => 'stop,unsubscribe,বন্ধ',
            'start_keywords' => 'start,চালু',
            'reminder_days' => '7,1',        // renewal reminder SMS this many days before a license ends
            'marketing_footer' => ['en' => 'Reply STOP to opt out', 'bn' => 'বন্ধ করতে STOP লিখে পাঠান'],
            'templates' => [
                'order_paid' => ['enabled' => false, 'sms' => true, 'whatsapp' => false, 'text' => [
                    'en' => 'Hi {name}, payment for {product} (order {order}) is received. Your license: {portal}',
                    'bn' => '{name}, {product}-এর পেমেন্ট পেয়েছি (অর্ডার {order})। লাইসেন্স দেখুন: {portal}',
                ]],
                'license_expiring' => ['enabled' => false, 'sms' => true, 'whatsapp' => false, 'text' => [
                    'en' => '{product} license ends on {date}. Renew: {link}',
                    'bn' => '{product}-এর লাইসেন্সের মেয়াদ শেষ {date}। নবায়ন করুন: {link}',
                ]],
            ],
        ],
    ],
];
