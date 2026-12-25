<?php

namespace App\Filament\Support;

use App\Models\Plan;
use App\Models\Product;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

/** The page builder's building blocks. Each one renders resources/views/blocks/{name}.blade.php. */
class PageBlocks
{
    public static function all(): array
    {
        return [
            self::hero(), self::divisions(), self::services(), self::products(), self::pricing(), self::stats(),
            self::features(), self::compare(), self::mediaText(), self::steps(), self::projects(), self::testimonials(), self::logos(),
            self::faq(), self::cta(), self::offer(), self::leadForm(), self::estimator(), self::contact(), self::richText(), self::posts(), self::team(),
            self::careers(), self::marquee(), self::html(),
        ];
    }

    protected static function layout(): Section
    {
        return Section::make('Section style')->collapsed()->compact()->schema([
            Grid::make(3)->schema([
                Select::make('background')->options(['paper' => 'Paper (default)', 'surface' => 'White', 'dark' => 'Deep green (Pine)', 'deep' => 'Second deep green (Leaf)', 'primary' => 'Brand colour', 'accent' => 'Accent colour'])->default('paper')->native(false),
                Select::make('spacing')->options(['normal' => 'Normal', 'tight' => 'Tight', 'loose' => 'Loose', 'none' => 'None'])->default('normal')->native(false),
                TextInput::make('anchor')->label('Anchor ID')->helperText('For links like #pricing')->alphaDash(),
            ]),
        ])->columnSpanFull();
    }

    protected static function heading(bool $eyebrow = true): array
    {
        return array_filter([
            $eyebrow ? Fields::text('eyebrow', 'Small label above heading') : null,
            Fields::textarea('heading', 'Heading', false, 2),
            Fields::textarea('subheading', 'Intro text', false, 2),
        ]);
    }

    protected static function button(string $prefix, string $label): Grid
    {
        return Grid::make(3)->schema([
            TextInput::make("{$prefix}_label.en")->label("$label text · English"),
            TextInput::make("{$prefix}_label.bn")->label("$label text · বাংলা"),
            TextInput::make("{$prefix}_url")->label("$label link")->placeholder('/contact'),
        ])->columnSpanFull();
    }

    protected static function divisionFilter(): Select
    {
        return Select::make('division')->options(['all' => 'Both divisions', 'studio' => 'GeckoX Studio', 'technology' => 'GeckoX Technology'])->default('all')->native(false);
    }

    public static function hero(): Block
    {
        return Block::make('hero')->label('Hero (top banner)')->icon('heroicon-o-star')->schema([
            Grid::make(2)->schema([
                Select::make('style')->options(['home' => 'Homepage (headline + product preview)', 'split' => 'Text + image', 'centered' => 'Centered', 'division' => 'Division (dark)'])->default('split')->required()->live()->native(false),
                Select::make('division')->options(['studio' => 'GeckoX Studio', 'technology' => 'GeckoX Technology'])->placeholder('None')->native(false),
            ]),
            ...self::heading(),
            self::button('primary', 'Main button'),
            self::button('secondary', 'Second button'),
            Fields::lines('points', 'Short points under the buttons'),
            Fields::image('image', 'Image (text + image style)', 'blocks'),
            Repeater::make('slides')->label('Homepage slides (move right to left on their own; one per division)')
                ->visible(fn ($get) => $get('style') === 'home')
                ->schema([
                    Fields::division(false),
                    Fields::textarea('heading', 'Headline (one line per row)', true, 2),
                    Fields::textarea('subheading', 'Text under the headline', false, 2),
                    self::button('button', 'Button'),
                    Fields::lines('stats', 'Two facts, written "value | what it means", e.g. "3 ad platforms | Meta, Google and TikTok"'),
                    Fields::image('image', 'Photo (4:3). Empty: a built-in example screen for this division is shown', 'blocks'),
                    Fields::text('image_alt', 'Photo description (for blind visitors and Google)'),
                ])
                ->defaultItems(0)->reorderable()->collapsible()->collapsed()->maxItems(4)
                ->itemLabel(fn (array $state) => $state['heading']['en'] ?? null)->columnSpanFull(),
            TextInput::make('slide_seconds')->label('Seconds each slide stays')->numeric()->minValue(2)->maxValue(20)->step(0.5)->placeholder('4.5')
                ->visible(fn ($get) => $get('style') === 'home'),
        ]);
    }

    public static function divisions(): Block
    {
        $side = fn (string $d, string $label) => Section::make($label)->compact()->schema([
            Fields::text("{$d}_title", 'Title'),
            Fields::textarea("{$d}_text", 'Text', false, 2),
            Fields::lines("{$d}_points", 'Points'),
            Grid::make(3)->schema([
                TextInput::make("{$d}_button.en")->label('Button · English'),
                TextInput::make("{$d}_button.bn")->label('Button · বাংলা'),
                TextInput::make("{$d}_url")->label('Link')->default("/$d"),
            ]),
        ]);

        return Block::make('divisions')->label('Two divisions side by side')->icon('heroicon-o-squares-2x2')->schema([
            ...self::heading(), $side('studio', 'GeckoX Studio'), $side('technology', 'GeckoX Technology'), self::layout(),
        ]);
    }

    public static function services(): Block
    {
        return Block::make('services')->label('Services list')->icon('heroicon-o-briefcase')->schema([
            ...self::heading(),
            Grid::make(4)->schema([
                self::divisionFilter(),
                Select::make('style')->options(['grid' => 'Cards', 'list' => 'Numbered list', 'columns' => 'Price list, divisions side by side', 'capabilities' => 'Capabilities grid (both divisions in turn)', 'tiles' => 'Soft cards with icon tiles and tags (both divisions in turn)'])->default('grid')->native(false),
                TextInput::make('limit')->numeric()->default(6),
                Toggle::make('show_all_link')->label('"View all" link')->default(true)->inline(false),
            ]),
            Toggle::make('featured_only')->label('Only featured services'),
            Toggle::make('quote_only')->label('Only services without packages (quote-based)'),
            self::layout(),
        ]);
    }

    public static function products(): Block
    {
        return Block::make('products')->label('Products (SaaS / packages)')->icon('heroicon-o-cube')->schema([
            ...self::heading(),
            Grid::make(4)->schema([
                Select::make('type')->options(['all' => 'All', 'saas' => 'Software (SaaS)', 'package' => 'Service packages'])->default('all')->native(false),
                Select::make('style')->options(['cards' => 'Cards', 'list' => 'Two-column list, centred heading'])->default('cards')->native(false),
                TextInput::make('limit')->numeric()->default(6),
                Toggle::make('featured_only')->label('Featured only')->inline(false),
                Toggle::make('show_all_link')->label('"View all" link')->default(true)->inline(false),
            ]),
            self::layout(),
        ]);
    }

    public static function pricing(): Block
    {
        return Block::make('pricing')->label('Pricing table')->icon('heroicon-o-currency-bangladeshi')->schema([
            ...self::heading(),
            Select::make('product_id')->label('Show plans of one product')->options(fn () => Product::query()->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')]))->searchable()
                ->helperText('Or leave empty and pick a division below to list every service package of that division.'),
            Select::make('division')->label('…or all packages of')->options(['studio' => 'GeckoX Studio', 'technology' => 'GeckoX Technology', 'all' => 'Both divisions'])->native(false),
            self::layout(),
        ]);
    }

    public static function stats(): Block
    {
        return Block::make('stats')->label('Numbers / facts row')->icon('heroicon-o-chart-bar')->schema([
            ...self::heading(),
            Repeater::make('items')->schema([
                Grid::make(3)->schema([
                    TextInput::make('value.en')->label('Number / short value')->required(),
                    TextInput::make('label.en')->label('Label · English')->required(),
                    TextInput::make('label.bn')->label('Label · বাংলা'),
                ]),
            ])->defaultItems(4)->maxItems(6)->reorderable(),
            self::layout(),
        ]);
    }

    public static function features(): Block
    {
        return Block::make('features')->label('Feature grid (icon + text)')->icon('heroicon-o-sparkles')->schema([
            ...self::heading(),
            Grid::make(2)->schema([
                Select::make('columns')->options([2 => '2', 3 => '3', 4 => '4'])->default(3)->native(false),
                Select::make('align')->options(['left' => 'Heading left', 'center' => 'Heading centered'])->default('left')->native(false),
            ]),
            Repeater::make('items')->schema([
                Select::make('icon')->options(Fields::heroicons())->searchable(),
                Fields::text('title', 'Title', true),
                Fields::textarea('text', 'Text', false, 2),
            ])->collapsible()->itemLabel(fn (array $state) => $state['title']['en'] ?? null),
            self::layout(),
        ]);
    }

    public static function compare(): Block
    {
        $mark = fn (string $name, string $label) => Select::make($name)->label($label)->options(['yes' => 'Yes', 'partly' => 'Sometimes', 'no' => 'No'])->default('yes')->native(false);

        return Block::make('compare')->label('Comparison table (us vs other options)')->icon('heroicon-o-scale')->schema([
            ...self::heading(),
            Grid::make(3)->schema([
                TextInput::make('col_us.en')->label('Our column · English')->default('GeckoX'),
                TextInput::make('col_a.en')->label('Option 2 · English'),
                TextInput::make('col_b.en')->label('Option 3 · English'),
                TextInput::make('col_us.bn')->label('Our column · বাংলা')->default('GeckoX'),
                TextInput::make('col_a.bn')->label('Option 2 · বাংলা'),
                TextInput::make('col_b.bn')->label('Option 3 · বাংলা'),
            ])->columnSpanFull(),
            Repeater::make('rows')->schema([
                Fields::text('label', 'What is compared', true),
                Grid::make(3)->schema([$mark('us', 'Us'), $mark('a', 'Option 2'), $mark('b', 'Option 3')]),
            ])->collapsible()->itemLabel(fn (array $state) => $state['label']['en'] ?? null),
            Fields::text('note', 'Small note under the table'),
            self::button('button', 'Button'),
            self::layout(),
        ]);
    }

    public static function mediaText(): Block
    {
        return Block::make('media_text')->label('Image + text')->icon('heroicon-o-photo')->schema([
            ...self::heading(),
            Fields::rich('body', 'Body text'),
            Fields::lines('points', 'Checklist points'),
            Grid::make(2)->schema([
                Fields::image('image', 'Image', 'blocks'),
                Select::make('image_side')->options(['right' => 'Image on the right', 'left' => 'Image on the left'])->default('right')->native(false),
            ]),
            Toggle::make('image_whole')->label('Show the whole picture')->helperText('For a screenshot: nothing is cut off at the sides.'),
            self::button('button', 'Button'),
            self::layout(),
        ]);
    }

    public static function steps(): Block
    {
        return Block::make('steps')->label('Process steps')->icon('heroicon-o-queue-list')->schema([
            ...self::heading(),
            Repeater::make('items')->schema([
                Fields::text('title', 'Step title', true),
                Fields::textarea('text', 'Step text', false, 2),
                Fields::text('meta', 'Tag (e.g. "Day 1–3")'),
                TextInput::make('icon')->label('Icon (Heroicons name, optional)')->placeholder('rocket-launch'),
            ])->collapsible()->itemLabel(fn (array $state) => $state['title']['en'] ?? null),
            self::button('button', 'Button'),
            Grid::make(2)->schema([
                Select::make('style')->options(['timeline' => 'Timeline across', 'split' => 'Heading left, steps right', 'path' => 'Centred path, steps left and right'])->default('timeline')->native(false),
            ]),
            Fields::image('image', 'Picture under the heading (heading-left style)', 'blocks'),
            self::layout(),
        ]);
    }

    public static function projects(): Block
    {
        return Block::make('projects')->label('Case studies / work')->icon('heroicon-o-trophy')->schema([
            ...self::heading(), Grid::make(3)->schema([self::divisionFilter(), TextInput::make('limit')->numeric()->default(4),
                Select::make('style')->options(['cards' => 'Cards', 'tabs' => 'One at a time, clients as tabs'])->default('cards')->native(false)]), self::layout(),
        ]);
    }

    public static function testimonials(): Block
    {
        return Block::make('testimonials')->label('Testimonials')->icon('heroicon-o-chat-bubble-left-right')->schema([
            ...self::heading(), self::divisionFilter(), self::layout(),
        ]);
    }

    public static function logos(): Block
    {
        return Block::make('logos')->label('Client logos')->icon('heroicon-o-building-office')->schema([
            Fields::text('heading', 'Line above logos'), self::layout(),
        ]);
    }

    public static function faq(): Block
    {
        return Block::make('faq')->label('FAQ')->icon('heroicon-o-question-mark-circle')->schema([
            ...self::heading(),
            Select::make('group')->options(['all' => 'All', 'general' => 'General', 'studio' => 'Studio', 'technology' => 'Technology', 'billing' => 'Billing & licenses'])->default('general')->helperText('Questions come from Content → FAQs, unless you add custom ones below.')->native(false),
            Fields::faqs('items', 'Custom questions (optional)'),
            self::layout(),
        ]);
    }

    public static function cta(): Block
    {
        return Block::make('cta')->label('Call to action banner')->icon('heroicon-o-megaphone')->schema([
            Fields::textarea('heading', 'Heading', true, 2),
            Fields::textarea('text', 'Text', false, 2),
            self::button('primary', 'Main button'),
            self::button('secondary', 'Second button'),
            Select::make('style')->options(['dark' => 'Dark', 'primary' => 'Brand colour', 'accent' => 'Accent colour'])->default('dark')->native(false),
        ]);
    }

    /** A product and its plans with the order form, so an ad can land straight on a page that sells. */
    public static function offer(): Block
    {
        $plans = fn (Get $get) => Plan::query()->where('product_id', (int) $get('product_id'))->where('is_active', true)
            ->orderBy('sort')->get()->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en').' · '.__('site.period_name.'.$p->billing_period, [], 'en').' · ৳'.number_format((float) $p->price_bdt)])->all();

        return Block::make('offer')->label('Product + order form (for ad landing pages)')->icon('heroicon-o-shopping-cart')->schema([
            Grid::make(2)->schema([
                Select::make('product_id')->label('Product or service package')->required()->searchable()->live()
                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('type')->orderBy('sort')->get()
                        ->groupBy(fn ($p) => $p->type === 'package' ? 'Service packages' : 'Software products')
                        ->map(fn ($g) => $g->mapWithKeys(fn ($p) => [$p->id => $p->tr('name', 'en')]))->all()),
                Select::make('plan_ids')->label('Plans / packages to offer')->multiple()->options($plans)
                    ->helperText('Leave empty to offer every active plan. Pick one to sell just that package.'),
                Select::make('plan_id')->label('Selected when the page opens')->options($plans)->placeholder('The most chosen plan')
                    ->helperText('Visitors can still switch. A link with ?plan=ID picks one too.'),
                Toggle::make('show_plans')->label('Show the plan cards above the form')->default(true)->inline(false),
            ]),
            ...self::heading(),
            Fields::text('form_heading', 'Order form heading'),
            self::layout(),
        ]);
    }

    public static function leadForm(): Block
    {
        return Block::make('lead_form')->label('Lead form (for ad landing pages)')->icon('heroicon-o-inbox-arrow-down')->schema([
            ...self::heading(),
            Fields::lines('points', 'Why-us points next to the form'),
            Grid::make(3)->schema([
                Select::make('division')->options(['studio' => 'Studio', 'technology' => 'Technology'])->placeholder('Any')->native(false),
                TextInput::make('service_interest')->label('Pre-selected service (slug)'),
                Toggle::make('compact')->label('Short form (name + phone + message)')->inline(false),
            ]),
            Fields::text('button_label', 'Button text'),
            self::layout(),
        ]);
    }

    public static function contact(): Block
    {
        return Block::make('contact')->label('Contact details + form')->icon('heroicon-o-envelope')->schema([
            ...self::heading(),
            TextInput::make('map_embed')->label('Google Maps embed URL')->url(),
            Fields::text('button_label', 'Button text'),
            self::layout(),
        ]);
    }

    public static function richText(): Block
    {
        return Block::make('rich_text')->label('Text / article')->icon('heroicon-o-document-text')->schema([
            ...self::heading(),
            Fields::rich('content', 'Content'),
            Grid::make(2)->schema([
                Select::make('width')->options(['narrow' => 'Narrow (reading)', 'wide' => 'Wide'])->default('narrow')->native(false),
                Select::make('align')->options(['left' => 'Left', 'center' => 'Centered'])->default('left')->native(false),
            ]),
            self::layout(),
        ]);
    }

    public static function posts(): Block
    {
        return Block::make('posts')->label('Latest blog posts')->icon('heroicon-o-newspaper')->schema([
            ...self::heading(), TextInput::make('limit')->numeric()->default(3), self::layout(),
        ]);
    }

    public static function team(): Block
    {
        return Block::make('team')->label('Team members')->icon('heroicon-o-user-group')->schema([...self::heading(), self::layout()]);
    }

    public static function careers(): Block
    {
        return Block::make('careers')->label('Open jobs')->icon('heroicon-o-academic-cap')->schema([...self::heading(), self::layout()]);
    }

    public static function marquee(): Block
    {
        return Block::make('marquee')->label('Scrolling words strip')->icon('heroicon-o-arrows-right-left')->schema([
            Fields::lines('items', 'Words / phrases'),
            Select::make('background')->options(['paper' => 'Light', 'dark' => 'Dark'])->default('paper')->native(false),
        ]);
    }

    public static function html(): Block
    {
        return Block::make('html')->label('Custom HTML / embed')->icon('heroicon-o-code-bracket')->schema([
            Textarea::make('code_raw')->label('HTML (shown in both languages)')->rows(8)->helperText('For embeds such as YouTube, Calendly or a Google Form. Only paste code you trust.'),
            TextInput::make('anchor')->label('Anchor ID')->alphaDash(),
        ]);
    }

    public static function estimator(): Block
    {
        return Block::make('estimator')->label('Project cost calculator')->icon('heroicon-o-calculator')->schema([
            ...self::heading(),
            Repeater::make('types')->label('Project types (base price)')->schema([
                Grid::make(3)->schema([Fields::text('label', 'Project type', true), TextInput::make('price')->label('Base price (৳)')->numeric()->required(), TextInput::make('pages')->label('Pages included')->numeric()->default(5)]),
            ])->collapsible()->collapsed()->defaultItems(0),
            TextInput::make('page_price')->label('Price per extra page (৳)')->numeric()->default(1500),
            Repeater::make('extras')->label('Optional features')->schema([
                Grid::make(2)->schema([Fields::text('label', 'Feature', true), TextInput::make('price')->label('Price (৳)')->numeric()->required()]),
            ])->collapsible()->collapsed()->defaultItems(0),
            TextInput::make('spread')->label('Range shown (± %)')->numeric()->default(15),
            self::layout(),
        ]);
    }
}
