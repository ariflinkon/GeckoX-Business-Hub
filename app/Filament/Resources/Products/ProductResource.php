<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Software\SoftwareResource;
use App\Filament\Support\Fields;
use App\Filament\Support\ProductBlocks;
use App\Models\License;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Support\Slugs;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Products';

    protected static ?string $modelLabel = 'Product';

    protected static ?string $recordTitleAttribute = 'slug';

    /** Software only (Cloud, Excel, Desktop, Mobile). Service packages live in Catalog → Packages. */
    public const TYPE = 'saas';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', static::TYPE);
    }

    /** The item stays marked while a product's own page is open. */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return static::software() ? [static::getRouteBaseName().'.*', SoftwareResource::getRouteBaseName().'.*'] : static::getRouteBaseName().'.*';
    }

    /** Where a click in the list goes: the product's own page with all its menus, or its form for people who may only edit. */
    public static function home(Product $record): string
    {
        return static::software() && SoftwareResource::canAccess() ? SoftwareResource::getUrl('view', ['record' => $record]) : static::getUrl('edit', ['record' => $record]);
    }

    public static function software(): bool
    {
        return static::TYPE === 'saas';
    }

    /** The slug of a category id (cloud, excel, desktop, mobile…), cached for the request. */
    public static function categorySlug(mixed $id): ?string
    {
        static $slugs = null;
        $slugs ??= ProductCategory::query()->pluck('slug', 'id');

        return $id ? ($slugs[$id] ?? null) : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('product')->tabs([
                Tab::make('Product')->schema([
                    Grid::make(3)->schema([
                        Fields::division(),
                        Hidden::make('type')->default(static::TYPE),
                        Fields::slug('name.en')->rule(fn (?Product $record) => Slugs::forProduct($record))
                            ->prefix(fn () => preg_replace('#^https?://#', '', url('/')).'/'),
                    ]),
                    Fields::text('name', 'Product name', true),
                    Fields::textarea('tagline', 'One-line pitch (also shown in the Products menu)', false, 2),
                    Grid::make(2)->schema([
                        Select::make('product_category_id')->label('Category')->relationship('category', 'slug', fn ($query) => $query->orderBy('sort'))
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'en'))->preload()->native(false)->required()->live()
                            // a choice that does not fit the new category (e.g. "GeckoX cloud" for a desktop app) is cleared
                            ->afterStateUpdated(fn (Get $get, Set $set) => array_key_exists((string) $get('hosting'), Product::hostingOptions(static::categorySlug($get('product_category_id')))) ? null : $set('hosting', null))
                            ->helperText('Cloud, Excel, Desktop and Mobile show in the Products menu; Online tools shows in the Tools menu.'),
                        Select::make('product_niche_id')->label('Niche')->relationship('niche', 'slug', fn ($query) => $query->orderBy('sort'))
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'en'))->preload()->native(false)
                            ->placeholder('Other software')
                            ->helperText('Who it is for: the heading it is listed under in the Products menu. Add more in Product niches.'),
                        Select::make('hosting')->label('Where it runs')->native(false)
                            ->options(fn (Get $get) => Product::hostingOptions(static::categorySlug($get('product_category_id'))))
                            ->placeholder('Not shown')
                            ->in(fn (Get $get) => array_keys(Product::hostingOptions(static::categorySlug($get('product_category_id')))))
                            ->helperText(fn (Get $get) => match (static::categorySlug($get('product_category_id'))) {
                                'desktop' => 'The computers it installs on.',
                                'mobile' => 'The phones it installs on.',
                                'excel' => 'The Excel it works with.',
                                default => 'For cloud software: on GeckoX cloud, on the customer\'s own server, or either.',
                            }),
                    ])->visible(static::software()),
                    static::deliveryFields(),
                    Fields::rich('description', 'Long description'),
                    Grid::make(2)->schema([Fields::image('logo', 'Logo / icon', 'products'), Fields::image('cover', 'Cover / screenshot', 'products')]),
                    Grid::make(2)->schema([TextInput::make('demo_url')->url()->label('Live demo URL'), TextInput::make('docs_url')->url()->label('Documentation URL')]),
                ]),
                Tab::make('Plans & pricing')->badge(fn ($record) => $record?->plans()->count())->schema([
                    Placeholder::make('plans_help')->hiddenLabel()->content(static::software()
                        ? 'One plan per period shows one card per period (e.g. Excel: Monthly · 6 months · Yearly · Lifetime). Several plans with the same period (e.g. Starter · Business · Enterprise, all Monthly) show as tiers, with a period switch above them.'
                        : 'Each plan is one card on the service page and in the Pricing section.'),
                    Repeater::make('plans')->relationship()->orderColumn('sort')->schema([
                        Fields::text('name', 'Plan name', true),
                        Fields::text('summary', 'Who it is for'),
                        Grid::make(4)->schema([
                            TextInput::make('price_bdt')->label('Price (৳)')->numeric()->required()->default(0)->prefix('৳'),
                            TextInput::make('compare_price_bdt')->label('Old price (৳, optional)')->numeric()->prefix('৳'),
                            TextInput::make('price_usd')->label('Price outside Bangladesh and India ($)')->numeric()->prefix('$'),
                            Select::make('billing_period')->options(['monthly' => 'Monthly', 'quarterly' => '3 months', 'half_yearly' => '6 months', 'yearly' => 'Yearly', 'lifetime' => 'Lifetime', 'one_time' => 'One-time'])->default('monthly')->required()->native(false),
                        ]),
                        Grid::make(4)->schema([
                            TextInput::make('price_inr')->label('Price for India (₹, optional)')->numeric()->minValue(0)->prefix('₹')
                                ->helperText('Empty = the Taka price converted with the rate in Payments.'),
                            TextInput::make('compare_price_inr')->label('Old price (₹, optional)')->numeric()->minValue(0)->prefix('₹'),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('deposit_percent')->label('Allow advance payment (%)')->numeric()->minValue(10)->maxValue(90)->suffix('%')
                                ->helperText('e.g. 50: the buyer can pay half now and the rest on delivery. Empty = full payment only.'),
                            TextInput::make('delivery_days')->label('Delivery time (working days)')->numeric()->minValue(1),
                        ]),
                        TextInput::make('download_url')->label('Download link for this plan (optional)')->url()->maxLength(500)
                            ->helperText('Overrides the product\'s download link, e.g. a different file for the Lifetime plan.')->visible(static::software()),
                        Section::make('License server')->compact()->visible(static::software())->schema([
                            Grid::make(3)->schema([
                                Toggle::make('requires_license')->label('Issue a license after payment')->default(true)->inline(false),
                                Toggle::make('is_trial')->label('Free trial plan')->inline(false),
                                TextInput::make('renewal_price_bdt')->label('Renewal price (৳, optional)')->numeric()->prefix('৳')->helperText('Empty = same as the price.'),
                            ]),
                            Grid::make(4)->schema([
                                TextInput::make('license_plan_code')->label('Device license type')->placeholder('auto from billing period')
                                    ->helperText('Excel / desktop / Android: lifetime · term:1/3/6/12/24 · trial:MINUTES'),
                                TextInput::make('license_plan')->label('Subscription plan code')->placeholder('e.g. business')
                                    ->helperText('Cloud / self-hosted products: the plan code on the license server.'),
                                TextInput::make('license_months')->label('Months per payment')->numeric()->minValue(1),
                                Select::make('license_hosting')->label('Hosting')->options(['cloud' => 'Cloud', 'self_hosted' => 'Self-hosted'])->placeholder('Server default')->native(false),
                            ]),
                            TextInput::make('max_activations')->label('Devices (info only)')->numeric(),
                        ]),
                        Repeater::make('features')->label('Plan features')->schema([
                            Grid::make(3)->schema([
                                TextInput::make('text.en')->label('English')->required(),
                                TextInput::make('text.bn')->label('বাংলা'),
                                Toggle::make('included')->default(true)->inline(false),
                            ]),
                        ])->defaultItems(0)->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['text']['en'] ?? null),
                        Grid::make(4)->schema([
                            TextInput::make('cta_label.en')->label('Button · English')->placeholder('Get started'),
                            TextInput::make('cta_label.bn')->label('Button · বাংলা'),
                            Toggle::make('is_popular')->label('Highlight as popular')->inline(false),
                            Toggle::make('is_active')->label('On sale')->default(true)->inline(false),
                        ]),
                    ])->collapsible()->collapsed()->cloneable()->itemLabel(fn (array $state) => trim(($state['name']['en'] ?? 'Plan').' · ৳'.($state['price_bdt'] ?? 0).' · '.($state['billing_period'] ?? '')))->addActionLabel('Add plan')->defaultItems(0),
                ]),
                Tab::make('License server')->visible(static::software())->schema([
                    Grid::make(3)->schema([
                        TextInput::make('license_product_code')->label('Product code on the license server')
                            ->helperText('Exactly as in the License Panel (e.g. PSEM, INVENTPRO, geckox-grocery). Products synced from the server fill this in.')
                            ->datalist(fn () => collect(cache('geckox.license_products', []))->pluck('code')->all()),
                        Select::make('license_kind')->label('License kind')->options(['device' => 'Device license (Excel / desktop / Android)', 'subscription' => 'Subscription (cloud / self-hosted)'])->native(false)
                            ->helperText('Decides the word customers read: "License" for a device license, "Subscription" for a subscription. Set by the license server for synced products.'),
                        Select::make('source')->options(['local' => 'Made on the website', 'license' => 'Synced from the license server'])->default('local')->disabled()->dehydrated(false),
                    ]),
                    Placeholder::make('license_synced_at')->label('Last sync')
                        ->content(fn ($record) => $record?->license_synced_at?->diffForHumans() ?? 'Never'),
                ]),
                Tab::make('Features & FAQ')->schema([
                    Repeater::make('features')->schema([
                        Select::make('icon')->options(Fields::heroicons())->searchable(),
                        Fields::text('title', 'Feature', true),
                        Fields::textarea('text', 'Explanation', false, 2),
                    ])->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['title']['en'] ?? null)->defaultItems(0),
                    Fields::faqs(),
                ]),
                Tab::make('Sales page')->icon('heroicon-o-presentation-chart-line')->badge(fn ($record) => count($record?->landing ?? []) ?: null)->schema([
                    \Filament\Forms\Components\Builder::make('landing')->label('Sections under the product\'s top banner')
                        ->helperText('Leave empty for the standard layout (features, plans, FAQ). Add an "Order form" so visitors can buy without leaving the page.')
                        ->blocks(ProductBlocks::all())
                        ->blockNumbers(false)->collapsible()->collapsed()->cloneable()->reorderableWithButtons()
                        ->addActionLabel('Add a section')->columnSpanFull()
                        ->hintAction(Actions\Action::make('starter')->label('Start from the standard sales page')->icon('heroicon-o-sparkles')
                            ->requiresConfirmation()->modalDescription('Replaces the sections below with the standard order: problem → features → screenshots → reviews → plans → order form → promise → FAQ. Nothing is saved until you press Save.')
                            ->action(fn (Set $set) => $set('landing', ProductBlocks::starter()))),
                ]),
                Tab::make('SEO')->schema([
                    Fields::text('seo.title', 'Meta title'),
                    Fields::textarea('seo.description', 'Meta description', false, 2),
                    Fields::keywords('name.en'),
                ]),
            ])->columnSpanFull(),
            Grid::make(3)->schema([Toggle::make('is_active')->label('Visible')->default(true), Toggle::make('is_featured')->label('Featured'), TextInput::make('sort')->numeric()->default(0)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $running = fn (bool $trial) => License::query()->selectRaw('count(*)')->whereColumn('product_code', 'products.license_product_code')->running()->where('type', $trial ? '=' : '!=', 'trial');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'niche'])->select('products.*')->selectSub($running(false), 'customers_count')->selectSub($running(true), 'trials_count'))
            ->columns([
                ImageColumn::make('logo')->disk('public_uploads')->square()->label(''),
                TextColumn::make('name')->state(fn ($record) => $record->tr('name', 'en'))->description(fn ($record) => $record->tr('tagline', 'en'))->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q->whereRaw('lower(name) like ?', ['%'.mb_strtolower($search).'%'])->orWhere('slug', 'like', "%$search%")->orWhere('license_product_code', 'like', "%$search%"))),
                TextColumn::make('category.name')->label('Category')->state(fn ($record) => $record->category?->tr('name', 'en'))->placeholder('—'),
                TextColumn::make('niche.name')->label('Niche')->state(fn ($record) => $record->niche?->tr('name', 'en'))->placeholder('—')->visible(static::software()),
                TextColumn::make('license_product_code')->label('License code')->visible(static::software())->placeholder('—')
                    ->description(fn ($record) => $record->source === 'license' ? 'synced' : null),
                TextColumn::make('customers_count')->label('Paid customers')->numeric()->visible(static::software()),
                TextColumn::make('trials_count')->label('On trial')->numeric()->visible(static::software()),
                TextColumn::make('plans_count')->counts('plans')->label('Plans'),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('product_niche_id')->label('Niche')->relationship('niche', 'slug')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'en'))->visible(static::software()),
                SelectFilter::make('source')->visible(static::software())->options(['local' => 'Made on the website', 'license' => 'From the license server']),
            ])
            ->recordUrl(fn (Product $record) => static::home($record))
            ->recordActions([
                Actions\Action::make('open')->label(fn () => static::software() && SoftwareResource::canAccess() ? 'Open settings' : 'Edit')->icon(fn () => static::software() && SoftwareResource::canAccess() ? 'heroicon-o-cog-6-tooth' : 'heroicon-o-pencil-square')->url(fn (Product $record) => static::home($record)),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->reorderable('sort')->defaultSort('sort')->defaultPaginationPageOption(50);
    }

    /** How the customer gets the product after paying: license key, download link, or both. */
    public static function deliveryFields(): Section
    {
        return Section::make('Delivery after payment')->compact()->visible(static::software())
            ->description('Sent in the order confirmation e-mail with one-click buttons, and kept in the customer\'s account.')->schema([
                Grid::make(2)->schema([
                    Select::make('delivery')->label('What the customer gets')->native(false)->default('license_download')->required()
                        ->options(['license_download' => 'License key + download link', 'license' => 'License key only (cloud / web app)', 'download' => 'Download only, no license'])
                        ->helperText('"Download only" sells the product without the license server.'),
                    TextInput::make('download_url')->label('Download link')->url()->maxLength(500)->placeholder('https://drive.google.com/…')
                        ->helperText('Google Drive: set sharing to "Anyone with the link". The customer downloads with one click from the e-mail.'),
                ]),
                Fields::textarea('download_note', 'Install note in the e-mail (optional)', false, 2),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
