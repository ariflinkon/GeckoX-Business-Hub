<?php

/**
 * Online tools: separate apps on GeckoX's cloud that customers open from the Tools menu with their website account.
 * The key is the product code on the License Panel (products.license_product_code). See docs/online-tools.md.
 * The secret is shared with the tool's own .env and never leaves the two servers.
 */
return [
    'geckox-tender' => [
        'url' => env('TENDER_URL', 'https://geckox.net/tender'),
        'secret' => env('TENDER_TOOL_SECRET'),
        // What it answers at site/admin/*, shown live in Admin → Products.
        'admin' => ['tender-overview', 'companies', 'data', 'rules', 'reports', 'notices', 'branding'],
        // Its own name and colours, chosen on its Branding page (App\Services\ToolFace). These count until the tool has answered once.
        'face' => ['name' => 'টেন্ডার ম্যাচ', 'name_en' => 'Tender Match',
            'colours' => ['main' => '#2A4E45', 'accent' => '#D8FF85', 'deep' => '#172B26', 'ground' => '#F4F7F1', 'ink' => '#0B0D0C']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        // Its own admin page asks for a code from the phone. Customers' own data and the security log are only there.
        'admin_page' => 'admin',
    ],
    'geckox-sitelog' => [
        'url' => env('SITELOG_URL', 'https://geckox.net/construction-management'),
        'secret' => env('SITELOG_TOOL_SECRET'),
        // What it answers at site/admin/*, shown live in Admin → Products.
        'admin' => ['overview', 'customers', 'ai-log', 'settings', 'branding'],
        // Its own name and colours, chosen on its Branding page (App\Services\ToolFace). These count until the tool has answered once.
        'face' => ['name' => 'কনস্ট্রাকশন ম্যানেজমেন্ট', 'name_en' => 'Construction Management',
            'colours' => ['main' => '#2A4E45', 'accent' => '#D8FF85', 'deep' => '#172B26', 'ground' => '#F4F7F1', 'ink' => '#0B0D0C']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        // Has phone and desktop apps, and wants to hear at once when a customer's licence changes.
        'apps' => true,
        'push' => true,
        // Is told the language the visitor reads this website in. Without this a tool hears the site's default language.
        'visitor_locale' => true,
        // The first paid licence ends the trial. Otherwise a suspended customer would work on with what is left of it.
        'paid_ends_trial' => true,
    ],
    'geckox-estimate' => [
        'url' => env('ESTIMATE_URL', 'https://geckox.net/estimate'),
        'secret' => env('ESTIMATE_TOOL_SECRET'),
        // Where an administrator publishes the market prices all its customers start from.
        'prices_page' => 'admin/rates',
        // How to use it, in public/ as .mp4 and .jpg. Give a new version a new name: browsers keep the old file.
        'video' => 'videos/estimate-guide',
        'admin' => ['branding'],
        // Its own name and colours, chosen on its Branding page (App\Services\ToolFace). These count until the tool has answered once.
        'face' => ['name' => 'এস্টিমেট প্যাক', 'name_en' => 'Estimate Pack',
            'colours' => ['main' => '#1B4F8A', 'accent' => '#FFB703', 'deep' => '#0F2B4C', 'ground' => '#F3F5F8', 'ink' => '#101828']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
    ],
    'geckox-rent' => [
        'url' => env('RENT_URL', 'https://geckox.net/rent'),
        'secret' => env('RENT_TOOL_SECRET'),
        'admin' => ['overview', 'customers', 'settings', 'branding', 'channels'],
        // Its own name and colours, chosen on its Branding page (App\Services\ToolFace). These count until the tool has answered once.
        'face' => ['name' => 'বাড়ি ভাড়া', 'name_en' => 'House Rent',
            'colours' => ['main' => '#0F7A4A', 'accent' => '#C8F031', 'deep' => '#084329', 'ground' => '#F6F5F0', 'ink' => '#10140F']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        // Which form Settings shows (App\Filament\Resources\Software\Pages\RentSettingsForm).
        'settings_form' => 'rent',
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // May send its customers' bills, receipts and reminders through this website's SMS, WhatsApp and e-mail (App\Services\ToolMessages).
        'messages' => true,
        // They leave from here, so this website keeps which ways are open, for which package and how many a month (App\Services\ToolChannels).
        'channels_here' => true,
    ],
    'geckox-jewel' => [
        'url' => env('JEWEL_URL', 'https://geckox.net/jewel'),
        'secret' => env('JEWEL_TOOL_SECRET'),
        // What it answers at site/admin/*. The rate desk writes there too.
        'admin' => ['overview', 'customers', 'rates', 'settings', 'branding', 'channels'],
        // Its own name and colours, chosen on its Branding page (App\Services\ToolFace). These count until the tool has answered once.
        'face' => ['name' => 'জুয়েলারি শপ', 'name_en' => 'Jewellery Shop',
            'colours' => ['main' => '#2A4E45', 'accent' => '#D8FF85', 'deep' => '#172B26', 'ground' => '#FFFFFF', 'ink' => '#0B0D0C']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        // Which form Admin → Products → Settings shows for it.
        'settings_form' => 'jewel',
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Memos and reminders of a shop go through this website, as for the rent app.
        'messages' => true,
        // They leave from here, so this website keeps which ways are open, for which package and how many a month (App\Services\ToolChannels).
        'channels_here' => true,
    ],
    'geckox-travel' => [
        'url' => env('TRAVEL_URL', 'https://geckox.net/travel'),
        'secret' => env('TRAVEL_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail goes through this website. SMS and WhatsApp are refused: they never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        // Prints the letterhead of My account, Business, and hears at once when it changes.
        'branding' => true,
        // Ends its own sessions when a customer signs out other devices.
        'sign_out' => true,
        // Uses the fonts of this website and hears when they change (App\Services\ToolFonts).
        'fonts' => true,
        'admin' => ['branding', 'channels', 'channel-report'],
        // Has a name, a logo and colours of its own (App\Services\ToolFace). These are used until the tool has answered once.
        'face' => ['name' => 'ট্রাভেল ও উমরাহ', 'name_en' => 'Travel & Umrah',
            'colours' => ['main' => '#0B4F5C', 'accent' => '#C8963E', 'deep' => '#0A2E38', 'ground' => '#F5F7F7', 'ink' => '#16242A']],
    ],
    'geckox-pharmacy' => [
        'url' => env('PHARMACY_URL', 'https://geckox.net/pharmacy'),
        'secret' => env('PHARMACY_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // No 'messages': a pharmacy sends only through its own provider, never through this website.
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report'],
        'face' => ['name' => 'ফার্মেসি কাউন্টার', 'name_en' => 'Pharmacy Counter',
            'colours' => ['main' => '#007A5E', 'accent' => '#007A5E', 'deep' => '#14211F', 'ground' => '#EEF2F1', 'ink' => '#14211F']],
        // Where the Branding page differs for it: a white menu on top and a dark theme, a supporting colour with white letters,
        // no font of the store, and its plain mark is also the icon on a phone while there is no other.
        'branding_page' => ['top_menu' => true, 'accent_letters' => '#FFFFFF', 'store_font' => false, 'mark_as_app' => true,
            'accent_hint' => 'Marks the page that is open. The tool refuses a colour that is too light. Leave out red and amber: in this software they are warnings.'],
    ],
    'geckox-salon' => [
        'url' => env('SALON_URL', 'https://geckox.net/salon'),
        'secret' => env('SALON_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // SMS and WhatsApp are refused: they never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report'],
        'face' => ['name' => 'সেলুন ও পার্লার', 'name_en' => 'Salon & Parlour',
            'colours' => ['main' => '#6B1F3D', 'accent' => '#B4654A', 'deep' => '#4A1229', 'ground' => '#FAF7F8', 'ink' => '#241A1E']],
        'branding_page' => ['accent_letters' => '#FFFFFF', 'store_font' => false, 'mark_as_app' => true],
    ],
    'geckox-diag' => [
        'url' => env('DIAGNOSTIC_URL', 'https://geckox.net/diagnostic'),
        'secret' => env('DIAGNOSTIC_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // No 'messages': a centre writes to its patients only through its own WhatsApp or its own provider, never through this website.
        'branding' => true,
        'sign_out' => true,
        'fonts' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'country-rules', 'price-table'],
        'settings_form' => 'diagnostic',
        'face' => ['name' => 'ডায়াগনস্টিক ও ক্লিনিক', 'name_en' => 'Diagnostic & Clinic',
            'colours' => ['main' => '#6B1737', 'accent' => '#F7C9D3', 'deep' => '#4A2230', 'ground' => '#F4F5F7', 'ink' => '#221A1D']],
        'branding_page' => ['top_menu' => true, 'mark_as_app' => true],
    ],
    'geckox-karkhana' => [
        // Its own address, not a folder of this website: it needs PostgreSQL and is sold under its own name.
        'url' => env('KARKHANA_URL', 'https://karkhana.geckox.net'),
        'secret' => env('KARKHANA_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        'sign_out' => true,
        // The tool's own admin keeps the price table. geckox:tool-prices copies it here, and a change of package in the
        // middle of a term asks the tool what is left to pay (App\Services\ToolPrices).
        'prices' => true,
        // Sizes the page shows while the tool has not given its prices yet. The tool's own table decides once it has.
        'sizes' => [15, 25, 50, 100, 150],
        // Its own name and colours on the way in (App\Services\ToolFace); changed on its Branding page or in its own admin.
        'face' => ['name' => 'উৎপাদন ও মজুরি', 'name_en' => 'Production & Wages',
            'colours' => ['main' => '#C2480A', 'accent' => '#F28C4B', 'deep' => '#263340', 'ground' => '#F4F5F6', 'ink' => '#1A2027']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        'admin' => ['branding'],
    ],
    'geckox-mudi' => [
        'url' => env('MUDI_URL', 'https://geckox.net/grocery'),
        'secret' => env('MUDI_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // No 'messages': what a shop sends its customers never goes through GeckoX's own phones, number or mail.
        'sign_out' => true,
        // The whole look is on its Branding page here, and in its own admin, /grocery/admin, where its packages and channels are.
        'face' => ['name' => 'মুদি ও জেনারেল স্টোর POS', 'name_en' => 'Grocery & General Store POS',
            'colours' => ['main' => '#14573C', 'accent' => '#F0B323', 'deep' => '#1B211D', 'ground' => '#F6F7F4', 'ink' => '#1B211D']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
        'admin' => ['branding'],
    ],
    'geckox-farm' => [
        'url' => env('FARM_URL', 'https://geckox.net/farm'),
        'secret' => env('FARM_TOOL_SECRET'),
        // An Android and an iOS app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only the owner's own reports by e-mail. A farm's SMS and WhatsApp never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'lists', 'price-table'],
        'settings_form' => 'farm',
        // The package that holds both must cost more than each alone (App\Filament\Resources\Software\Pages\PriceTable).
        'combined' => ['both' => ['mobile', 'web']],
        // Has no price; a switch in the table of prices puts it on offer.
        'free_plan' => 'free',
        // A bigger package begins at once for the difference of the days that are left (App\Services\PlanChange). The sizes, small to large.
        'plan_change' => ['s', 'm', 'l'],
        'face' => ['name' => 'খামার', 'name_en' => 'Farm',
            'colours' => ['main' => '#1F1B16', 'accent' => '#FFC832', 'deep' => '#1F1B16', 'ground' => '#FBF7EE', 'ink' => '#1F1B16']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
    ],
    'geckox-gari' => [
        'url' => env('GARI_URL', 'https://geckox.net/gari'),
        'secret' => env('GARI_TOOL_SECRET'),
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'lists', 'price-table'],
        'settings_form' => 'gari',
        // Who reads the lists with a source, in the words of the page Lists.
        'list_readers' => 'Owners',
        'free_plan' => 'free',
        'face' => ['name' => 'গাড়ির মালিক ম্যানেজার', 'name_en' => 'Vehicle Owner Manager',
            'colours' => ['main' => '#2340C7', 'accent' => '#FFC21A', 'deep' => '#141B2E', 'ground' => '#F3F5FA', 'ink' => '#141B2E']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
    ],
    'geckox-dorji' => [
        'url' => env('DORJI_URL', 'https://geckox.net/dorji'),
        'secret' => env('DORJI_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp of a shop never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'price-table'],
        'settings_form' => 'dorji',
        // The package that holds both must cost more than each alone.
        'combined' => ['both' => ['mobile', 'web']],
        // The tool may ask for the two coupons of a referral, with this discount at most.
        'referral' => 50,
        'face' => ['name' => 'দর্জি ও টেইলার্স', 'name_en' => 'Dorji & Tailors',
            'colours' => ['main' => '#00585E', 'accent' => '#F5B700', 'deep' => '#003F44', 'ground' => '#F3F6F5', 'ink' => '#14262B']],
        // Its two fonts are one for text and one for headings, both in Bangla and English.
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters for text', 'Letters for headings, big numbers and buttons'],
            'font_hint' => 'What a shop sees until it chooses its own under Settings, Fonts. Memos follow it too.'],
    ],
    'geckox-gadget' => [
        'url' => env('GADGET_URL', 'https://geckox.net/gadget'),
        'secret' => env('GADGET_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'lists', 'price-table', 'phone-reports'],
        'settings_form' => 'gadget',
        'combined' => ['both' => ['mobile', 'web']],
        'list_readers' => 'Shops',
        'face' => ['name' => 'মোবাইল শপ ম্যানেজার', 'name_en' => 'Mobile Shop Manager',
            'colours' => ['main' => '#0B4FD8', 'accent' => '#DCE6FB', 'deep' => '#15171C', 'ground' => '#F2F4F7', 'ink' => '#15171C']],
        // This tool has letters for the text and letters for the headings, each for Bangla and English together.
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'font_hint' => 'What a shop sees until it chooses its own under Settings. Memos follow it too.'],
    ],
    'geckox-resto' => [
        'url' => env('RESTO_URL', 'https://geckox.net/resto'),
        'secret' => env('RESTO_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        // The highest discount for a shop that brings another one. The percentage itself is on the page Settings.
        'referral' => 50,
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'price-table'],
        'settings_form' => 'resto',
        'combined' => ['both' => ['mobile', 'web']],
        'face' => ['name' => 'রেস্টুরেন্ট ও ফাস্টফুড', 'name_en' => 'Restaurant & Fast Food',
            'colours' => ['main' => '#C62A1B', 'accent' => '#F2B01E', 'deep' => '#241614', 'ground' => '#F5F5F5', 'ink' => '#241614']],
        // This tool has letters for the text and letters for the headings, each for Bangla and English together.
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'font_hint' => 'What a restaurant sees until it chooses its own under Settings. Bills and the QR menu follow it too.'],
    ],
    'geckox-academy' => [
        'url' => env('ACADEMY_URL', 'https://geckox.net/academy'),
        'secret' => env('ACADEMY_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // One owner can run several institutes, each with a package of its own: the tool gets every licence, not only the best one.
        'many' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp never leave from GeckoX's own phones or number.
        'messages' => ['email'],
        'referral' => 50,
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'price-table'],
        'settings_form' => 'academy',
        'combined' => ['kg-both' => ['kg-mobile', 'kg-web'], 'school-both' => ['school-mobile', 'school-web'], 'madrasa-both' => ['madrasa-mobile', 'madrasa-web'], 'coaching-both' => ['coaching-mobile', 'coaching-web']],
        // The packages are kind-place-size. The page shows one kind and one size at a time (tools.php in lang names them).
        'choose' => ['kinds' => ['kg', 'school', 'madrasa', 'coaching'], 'kind' => 'school', 'sizes' => ['s', 'm', 'l'], 'size' => 'm'],
        'face' => ['name' => 'স্কুল, মাদ্রাসা ও কোচিং', 'name_en' => 'School, Madrasa & Coaching',
            'colours' => ['main' => '#2A3150', 'accent' => '#2456A6', 'deep' => '#17211C', 'ground' => '#F4F6F5', 'ink' => '#17211C']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'font_hint' => 'What an institute sees until it chooses its own under Settings. Receipts and mark sheets follow it too. Arabic keeps its own letters.'],
    ],
    'geckox-chamber' => [
        'url' => env('CHAMBER_URL', 'https://geckox.net/chamber'),
        'secret' => env('CHAMBER_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'overview'],
        'face' => ['name' => 'চেম্বারডেস্ক', 'name_en' => 'ChamberDesk',
            'colours' => ['main' => '#1E4D6B', 'accent' => '#C84B28', 'deep' => '#14232E', 'ground' => '#F4F7F8', 'ink' => '#14232E']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true],
    ],
    'geckox-garage' => [
        'url' => env('GARAGE_URL', 'https://geckox.net/garage'),
        'secret' => env('GARAGE_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp leave from the garage's own phone.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'price-table', 'ready-list'],
        'settings_form' => 'garage',
        'combined' => ['both' => ['mobile', 'web']],
        'face' => ['name' => 'গ্যারেজ ও পার্টস ম্যানেজার', 'name_en' => 'Garage & Parts Manager',
            'colours' => ['main' => '#27323C', 'accent' => '#F06A1A', 'deep' => '#14191F', 'ground' => '#EEF1F2', 'ink' => '#14191F']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'accent_hint' => 'Only the main button of a page, with dark letters on it. The tool refuses a colour that is too dark for that.',
            'font_hint' => 'What a garage sees until it chooses its own under Settings. Receipts follow it too.'],
    ],
    'geckox-cosmetics' => [
        'url' => env('COSMETICS_URL', 'https://geckox.net/cosmetics'),
        'secret' => env('COSMETICS_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp leave from the shop's own phone.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'price-table', 'cosmetics-list'],
        'settings_form' => 'cosmetics',
        'combined' => ['both' => ['mobile', 'web']],
        'face' => ['name' => 'সাজঘর', 'name_en' => 'SajGhor',
            'colours' => ['main' => '#47215A', 'accent' => '#F2A477', 'deep' => '#24161E', 'ground' => '#F6F5F7', 'ink' => '#24161E']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'accent_hint' => 'Only the main button of a page, with dark letters on it. The tool refuses a colour that is too dark for that.',
            'font_hint' => 'What a shop sees until it chooses its own under Settings. Receipts and the catalogue follow it too.'],
    ],
    'geckox-agri' => [
        'url' => env('AGRI_URL', 'https://geckox.net/agri'),
        'secret' => env('AGRI_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp leave from the shop's own phone.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        // Government prices, banned names, crops and rules are on the page Lists, each with its source.
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'lists', 'price-table'],
        'settings_form' => 'agri',
        'list_readers' => 'Shopkeepers',
        'combined' => ['both' => ['mobile', 'web']],
        'face' => ['name' => 'কৃষিঘর', 'name_en' => 'KrishiGhor',
            'colours' => ['main' => '#5A2E1F', 'accent' => '#F08A24', 'deep' => '#221510', 'ground' => '#F4F6F7', 'ink' => '#221510']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'accent_hint' => 'Only the main button of a page, with dark letters on it. The tool refuses a colour that is too dark for that.',
            'font_hint' => 'What a shop sees until it chooses its own under Settings. Receipts and the board follow it too.'],
    ],
    'geckox-mill' => [
        'url' => env('MILL_URL', 'https://geckox.net/mill'),
        'secret' => env('MILL_TOOL_SECRET'),
        // An Android app, whose versions are kept under Releases.
        'apps' => true,
        'push' => true,
        'visitor_locale' => true,
        'paid_ends_trial' => true,
        // Only e-mail, and only when it is switched on under Channels. SMS and WhatsApp leave from the mill's own phone.
        'messages' => ['email'],
        'branding' => true,
        'sign_out' => true,
        // Government prices, stock limits, quality scales, bag rules, varieties and papers are on the page Lists, each with its source.
        'admin' => ['branding', 'channels', 'channel-report', 'overview', 'customers', 'settings', 'lists', 'price-table'],
        'settings_form' => 'mill',
        'list_readers' => 'Millers',
        'combined' => ['both' => ['mobile', 'web']],
        'face' => ['name' => 'ধান ও চাল মিল', 'name_en' => 'Rice Mill Manager',
            'colours' => ['main' => '#6E2438', 'accent' => '#C8DC3C', 'deep' => '#4A1826', 'ground' => '#F6F7F7', 'ink' => '#141B21']],
        'branding_page' => ['store_font' => false, 'mark_as_app' => true, 'font_labels' => ['Letters of the text', 'Letters of the headings'],
            'accent_hint' => 'Only the main button of a page, with dark letters on it. The tool refuses a colour that is too dark for that.',
            'font_hint' => 'What a mill sees until it chooses its own under Settings. Slips, bag labels and the board follow it too.'],
    ],
];
