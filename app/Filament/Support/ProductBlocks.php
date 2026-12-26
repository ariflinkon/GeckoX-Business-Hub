<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;

/**
 * Sections for a product's own sales (funnel) page. The product blocks read the product itself
 * (its features, plans, FAQs), so nothing is typed twice; the general page blocks can be mixed in.
 * Each one renders resources/views/blocks/{name}.blade.php with $product available.
 */
class ProductBlocks extends PageBlocks
{
    public static function all(): array
    {
        return [
            self::problemSolution(), self::productFeatures(), self::gallery(), self::productPricing(), self::checkout(),
            self::guarantee(), self::productFaq(), self::tenderList(), self::tenderSample(), self::sitelogSample(), self::rentSample(), self::jewelSample(), self::testProfit(), self::chickCost(),
            // General blocks that fit a sales page
            self::stats(), self::features(), self::compare(), self::mediaText(), self::steps(), self::testimonials(), self::logos(),
            self::faq(), self::cta(), self::richText(), self::leadForm(), self::html(),
        ];
    }

    /** The standard funnel order, used by "Start from the standard sales page". */
    public static function starter(): array
    {
        $h = fn (string $en, string $bn) => ['en' => $en, 'bn' => $bn];

        return [
            ['type' => 'problem_solution', 'data' => ['heading' => $h('What changes when you switch', 'বদলালে কী বদলায়'), 'before_label' => $h('Today', 'এখন'), 'after_label' => $h('With this software', 'এই সফটওয়্যারে'), 'problems' => [], 'solutions' => []]],
            ['type' => 'product_features', 'data' => ['eyebrow' => $h('Features', 'ফিচার'), 'heading' => $h('What it does', 'যা যা করে')]],
            ['type' => 'gallery', 'data' => ['eyebrow' => $h('Screenshots', 'স্ক্রিনশট'), 'heading' => $h('See it before you buy', 'কেনার আগে দেখে নিন'), 'images' => []]],
            ['type' => 'testimonials', 'data' => ['heading' => $h('What customers say', 'কাস্টমাররা যা বলেন'), 'division' => 'technology']],
            ['type' => 'product_pricing', 'data' => ['eyebrow' => $h('Pricing', 'মূল্য'), 'heading' => $h('Pick a plan', 'একটা প্ল্যান বেছে নিন'), 'buy_here' => true, 'background' => 'surface']],
            ['type' => 'checkout', 'data' => ['heading' => $h('Complete your order', 'অর্ডার সম্পন্ন করুন')]],
            ['type' => 'guarantee', 'data' => ['icon' => 'shield-check', 'title' => $h('Licence key by email, the moment you pay', 'পেমেন্টের সাথে সাথেই ইমেইলে লাইসেন্স কী'), 'text' => $h('Your licence is saved to your account too, so you can download, renew or move it any time.', 'লাইসেন্স আপনার অ্যাকাউন্টেও থাকে, তাই যখন খুশি ডাউনলোড, রিনিউ বা অন্য কম্পিউটারে সরাতে পারবেন।')]],
            ['type' => 'product_faq', 'data' => ['heading' => $h('Questions', 'প্রশ্নোত্তর')]],
        ];
    }

    public static function problemSolution(): Block
    {
        return Block::make('problem_solution')->label('Problem → solution (before / after)')->icon('heroicon-o-arrows-right-left')->schema([
            ...self::heading(),
            Grid::make(2)->schema([
                Fields::text('before_label', 'Left column title (e.g. "Today")'),
                Fields::text('after_label', 'Right column title (e.g. "With this software")'),
            ])->columnSpanFull(),
            Grid::make(2)->schema([
                Fields::lines('problems', 'Problems the customer has now'),
                Fields::lines('solutions', 'How the product solves them'),
            ])->columnSpanFull(),
            self::layout(),
        ]);
    }

    public static function productFeatures(): Block
    {
        return Block::make('product_features')->label('This product\'s features')->icon('heroicon-o-sparkles')->schema([
            ...self::heading(),
            Placeholder::make('note')->hiddenLabel()->content('Shows the features from the "Features & FAQ" tab.'),
            self::layout(),
        ]);
    }

    public static function gallery(): Block
    {
        return Block::make('gallery')->label('Screenshots')->icon('heroicon-o-photo')->schema([
            ...self::heading(),
            Repeater::make('images')->schema([
                Fields::image('image', 'Screenshot', 'products/screens')->required(),
                Fields::text('caption', 'Caption'),
            ])->grid(2)->collapsible()->defaultItems(0),
            self::layout(),
        ]);
    }

    public static function tenderList(): Block
    {
        return Block::make('tender_list')->label('Tender tool: latest open tenders')->icon('heroicon-o-clipboard-document-list')->schema([
            ...self::heading(),
            Placeholder::make('note')->hiddenLabel()->content('Reads the newest tenders from the tool. Leave the heading empty for the standard one.'),
            self::layout(),
        ]);
    }

    public static function tenderSample(): Block
    {
        return Block::make('tender_sample')->label('Tender tool: example result')->icon('heroicon-o-scale')->schema([
            Placeholder::make('note')->hiddenLabel()->content('A made-up result, always marked as an example.'),
        ]);
    }

    public static function sitelogSample(): Block
    {
        return Block::make('sitelog_sample')->label('Construction Management: example report')->icon('heroicon-o-document-text')->schema([
            Placeholder::make('note')->hiddenLabel()->content('A made-up report, always marked as an example.'),
        ]);
    }

    public static function rentSample(): Block
    {
        return Block::make('rent_sample')->label('Landlord & Rent: example month')->icon('heroicon-o-home-modern')->schema([
            Placeholder::make('note')->hiddenLabel()->content('A made-up bill, caretaker\'s cash and receipt, always marked as an example.'),
        ]);
    }

    public static function testProfit(): Block
    {
        return Block::make('test_profit')->label('Diagnostic: profit of one test, a small calculator')->icon('heroicon-o-calculator')->schema([
            Placeholder::make('note')->hiddenLabel()->content('Reads the price of the kit, how many tests it gives and what the patient pays. It works in the browser of the visitor and keeps nothing.'),
        ]);
    }

    public static function chickCost(): Block
    {
        return Block::make('chick_cost')->label('Farm: cost of a kilogram, a small calculator')->icon('heroicon-o-calculator')->schema([
            Placeholder::make('note')->hiddenLabel()->content('Reads the price of a chick, the feed and the price of the day. It works in the browser of the visitor and keeps nothing.'),
        ]);
    }

    public static function jewelSample(): Block
    {
        return Block::make('jewel_sample')->label('Jewellery Shop: example day')->icon('heroicon-o-sparkles')->schema([
            Placeholder::make('note')->hiddenLabel()->content('A made-up memo with old gold, a karigar\'s two balances and a night count, always marked as an example.'),
        ]);
    }

    public static function productPricing(): Block
    {
        return Block::make('product_pricing')->label('This product\'s plans')->icon('heroicon-o-currency-bangladeshi')->schema([
            ...self::heading(),
            Toggle::make('buy_here')->label('Buy on this page')->helperText('Plan buttons open the order form further down this page (add the "Order form" section too). Off: they go to the separate checkout page.')->default(true),
            self::layout(),
        ]);
    }

    public static function checkout(): Block
    {
        return Block::make('checkout')->label('Order form (checkout on this page)')->icon('heroicon-o-shopping-bag')->schema([
            ...self::heading(false),
            Placeholder::make('note')->hiddenLabel()->content('The full checkout (account, payment, coupon) for the plan the visitor picked. The most chosen plan is selected until they pick one.'),
            self::layout(),
        ]);
    }

    public static function guarantee(): Block
    {
        return Block::make('guarantee')->label('Promise / guarantee strip')->icon('heroicon-o-shield-check')->schema([
            Select::make('icon')->options(Fields::heroicons())->searchable()->default('shield-check'),
            Fields::text('title', 'Promise', true),
            Fields::textarea('text', 'Details', false, 2),
            self::layout(),
        ]);
    }

    public static function productFaq(): Block
    {
        return Block::make('product_faq')->label('This product\'s FAQ')->icon('heroicon-o-question-mark-circle')->schema([
            ...self::heading(),
            Placeholder::make('note')->hiddenLabel()->content('Shows the questions from the "Features & FAQ" tab.'),
            self::layout(),
        ]);
    }
}
