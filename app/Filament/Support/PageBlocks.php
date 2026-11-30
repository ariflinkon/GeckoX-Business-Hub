<?php

namespace App\Filament\Support;

use App\Models\Product;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

/** The page builder's building blocks. Each one renders resources/views/blocks/{name}.blade.php. */
class PageBlocks
{
    public static function all(): array
    {
        return [
            self::hero(), self::divisions(), self::services(), self::products(), self::pricing(), self::stats(),
            self::features(), self::bento(), self::mediaText(), self::steps(), self::projects(), self::testimonials(), self::logos(),
            self::faq(), self::cta(), self::leadForm(), self::estimator(), self::contact(), self::richText(), self::posts(), self::team(),
            self::careers(), self::marquee(), self::html(),
        ];
    }

    protected static function layout(): Section
    {
        return Section::make('Section style')->collapsed()->compact()->schema([
            Grid::make(3)->schema([
                Select::make('background')->options(['paper' => 'Paper (default)', 'surface' => 'White', 'dark' => 'Dark', 'primary' => 'Brand colour', 'accent' => 'Accent colour'])->default('paper')->native(false),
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
                Select::make('style')->options(['home' => 'Homepage (Studio / Technology / Products picker)', 'split' => 'Text + image', 'centered' => 'Centered', 'division' => 'Division (dark)'])->default('split')->required()->live()->native(false),
                Select::make('division')->options(['studio' => 'GeckoX Studio', 'technology' => 'GeckoX Technology'])->placeholder('None')->native(false),
            ]),
            ...self::heading(),
            self::button('primary', 'Main button'),
            self::button('secondary', 'Second button'),
            Fields::lines('points', 'Short points under the buttons'),
            Fields::text('studio_line', 'Studio card line (homepage style)'),
            Fields::text('technology_line', 'Technology card line (homepage style)'),
            Fields::text('products_line', 'Products card line (homepage style)'),
            Fields::text('badge_tag', 'Pill tag, e.g. "New" (homepage style)'),
            Fields::text('badge_label', 'Pill text above the heading (homepage style)'),
            TextInput::make('badge_url')->label('Pill link (homepage style)')->placeholder('/products'),
            Fields::text('stack_label', 'Label for the tools strip (homepage style)'),
            Fields::lines('stack', 'Tools and platforms strip (homepage style)'),
            Fields::image('image', 'Image (text + image style)', 'blocks'),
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
                Select::make('style')->options(['grid' => 'Cards', 'list' => 'Numbered list', 'columns' => 'Price list, divisions side by side'])->default('grid')->native(false),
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

    public static function bento(): Block
    {
        return Block::make('bento')->label('Bento grid (tiles with live previews)')->icon('heroicon-o-squares-plus')->schema([
            ...self::heading(),
            Repeater::make('items')->schema([
                Grid::make(3)->schema([
                    Select::make('visual')->label('Preview')->options([
                        'ads' => 'Ad campaign results', 'web' => 'Website + speed scores', 'code' => 'Code editor',
                        'flow' => 'AI automation flow', 'products' => 'Our software (from the catalog)', 'seo' => 'Search result',
                    ])->placeholder('None')->native(false),
                    Select::make('span')->label('Width (of 12)')->options([4 => '4', 5 => '5', 6 => '6', 7 => '7', 8 => '8', 12 => '12'])->default(6)->native(false),
                    TextInput::make('url')->label('Link')->placeholder('/studio'),
                ]),
                Fields::text('label', 'Small label'),
                Fields::text('title', 'Title', true),
                Fields::textarea('text', 'Text', false, 2),
            ])->collapsible()->itemLabel(fn (array $state) => $state['title']['en'] ?? null),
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
            ])->collapsible()->itemLabel(fn (array $state) => $state['title']['en'] ?? null),
            self::button('button', 'Button'),
            self::layout(),
        ]);
    }

    public static function projects(): Block
    {
        return Block::make('projects')->label('Case studies / work')->icon('heroicon-o-trophy')->schema([
            ...self::heading(), Grid::make(2)->schema([self::divisionFilter(), TextInput::make('limit')->numeric()->default(4)]), self::layout(),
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
