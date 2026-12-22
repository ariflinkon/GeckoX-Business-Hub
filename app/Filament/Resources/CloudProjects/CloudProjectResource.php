<?php

namespace App\Filament\Resources\CloudProjects;

use App\Filament\Resources\Products\ProductResource;
use App\Models\License;
use App\Models\Product;
use App\Services\OnlineTools;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Cloud projects: one item in the left bar for every cloud product, now and later. It lists them by name; a click opens the
 * project, and everything about it is in the menu on that page, the same for every project. A new cloud product in
 * Catalog → Products is in the list by itself; config/tools.php says what a connected online tool can do from here.
 */
class CloudProjectResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $slug = 'cloud-projects';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cloud';

    protected static ?string $navigationLabel = 'Cloud projects';

    protected static ?string $modelLabel = 'Cloud project';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'slug';

    /** The same product is already found through Products. */
    protected static bool $isGloballySearchable = false;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->cloud();
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof Product ? (string) $record->tr('name', 'en') : static::getModelLabel();
    }

    /** @return class-string<Page>[] the menu inside a project. A page that a project has no use for hides itself. */
    public static function getRecordSubNavigation(Page $page): array
    {
        return $page->generateNavigationItems([
            Pages\Overview::class, Pages\Customers::class, Pages\EditProject::class,
            Pages\TenderData::class, Pages\TenderRules::class, Pages\TenderReports::class, Pages\AiLog::class, Pages\Releases::class, Pages\Settings::class, Pages\History::class,
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProductResource::form($schema);
    }

    public static function table(Table $table): Table
    {
        $running = fn (bool $trial) => License::query()->selectRaw('count(*)')->whereColumn('product_code', 'products.license_product_code')->running()->where('type', $trial ? '=' : '!=', 'trial');

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category')->select('products.*')->selectSub($running(false), 'customers_count')->selectSub($running(true), 'trials_count'))
            ->columns([
                ImageColumn::make('logo')->disk('public_uploads')->square()->label(''),
                TextColumn::make('name')->label('Project')->state(fn (Product $record) => $record->tr('name', 'en'))->description(fn (Product $record) => $record->tr('tagline', 'en'))->weight('medium')->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $q) => $q->whereRaw('lower(name) like ?', ['%'.mb_strtolower($search).'%'])->orWhere('slug', 'like', "%$search%")->orWhere('license_product_code', 'like', "%$search%"))),
                TextColumn::make('category')->state(fn (Product $record) => $record->category?->tr('name', 'en'))->placeholder('—'),
                TextColumn::make('customers_count')->label('Paid customers')->numeric()->sortable(),
                TextColumn::make('trials_count')->label('On trial')->numeric()->sortable(),
                TextColumn::make('connection')->badge()->state(fn (Product $record) => self::connection($record))->color(fn (string $state) => match ($state) {
                    'Connected' => 'success', 'Secret missing' => 'warning', default => 'gray'
                }),
                TextColumn::make('is_active')->label('Website')->badge()->formatStateUsing(fn (bool $state) => $state ? 'Live' : 'Hidden')->color(fn (bool $state) => $state ? 'success' : 'gray'),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Website')->trueLabel('Live')->falseLabel('Hidden')])
            ->recordUrl(fn (Product $record) => static::getUrl('view', ['record' => $record]))
            ->recordActions([Action::make('open')->label('Open settings')->icon('heroicon-o-cog-6-tooth')->url(fn (Product $record) => static::getUrl('view', ['record' => $record]))])
            ->defaultSort('sort')
            ->emptyStateHeading('No cloud project yet')
            ->emptyStateDescription('A product that runs on a server appears here as soon as it is added.');
    }

    /** Whether the project is an online tool that this website can talk to. */
    public static function connection(Product $product): string
    {
        return match (true) {
            ! OnlineTools::is($product->license_product_code) => 'Not an online tool',
            app(OnlineTools::class)->ready($product->license_product_code) => 'Connected',
            default => 'Secret missing',
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'view' => Pages\Overview::route('/{record}'),
            'customers' => Pages\Customers::route('/{record}/customers'),
            'edit' => Pages\EditProject::route('/{record}/product'),
            'data' => Pages\TenderData::route('/{record}/data'),
            'rules' => Pages\TenderRules::route('/{record}/rules'),
            'reports' => Pages\TenderReports::route('/{record}/reports'),
            'ai-log' => Pages\AiLog::route('/{record}/ai-log'),
            'releases' => Pages\Releases::route('/{record}/releases'),
            'settings' => Pages\Settings::route('/{record}/settings'),
            'history' => Pages\History::route('/{record}/history'),
        ];
    }
}
