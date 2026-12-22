<?php

namespace App\Filament\Resources\ProductCategories;

use App\Filament\Support\Fields;
use App\Models\ProductCategory;
use App\Support\MegaMenuDefaults;
use App\Support\ProductMenu;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Cloud, Desktop, Mobile, Excel… Each one is a column in the Products or Tools mega menu and a filter on that page. */
class ProductCategoryResource extends Resource
{
    protected static ?string $model = ProductCategory::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-group';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationParentItem = 'Products';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Product category';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Name', true),
            Fields::text('description', 'One-line description'),
            Grid::make(3)->schema([
                Fields::slug('name.en'),
                Select::make('icon')->searchable()->native(false)->allowHtml()
                    ->options(collect(MegaMenuDefaults::ICONS)->mapWithKeys(fn ($i) => [$i => '<span style="display:inline-flex;align-items:center;gap:.5rem">'.svg('heroicon-o-'.$i, '', ['style' => 'width:18px;height:18px'])->toHtml().e($i).'</span>'])->all()),
                TextInput::make('sort')->numeric()->default(0),
            ]),
            Select::make('menu')->label('Shown in')->options(ProductMenu::MENUS)->default('products')->required()->native(false)
                ->helperText('The header menu and page (/products or /tools) where this category and its products appear.'),
            TagsInput::make('license_keys')->label('License server categories filed here')
                ->helperText('Products synced from the License Panel land in this category automatically. Codes: excel, desktop, android, cloud, self_hosted.')
                ->suggestions(['excel', 'desktop', 'android', 'ios', 'cloud', 'self_hosted']),
            Toggle::make('is_active')->label('Visible')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->state(fn ($record) => $record->tr('name', 'en'))->description(fn ($record) => $record->tr('name', 'bn')),
                TextColumn::make('slug'),
                TextColumn::make('menu')->label('Shown in')->state(fn ($record) => ProductMenu::MENUS[$record->menu] ?? $record->menu),
                TextColumn::make('license_keys')->label('License server')->badge()->placeholder('—'),
                TextColumn::make('products_count')->counts('products')->label('Products'),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->recordActions([Actions\EditAction::make()])
            ->toolbarActions([Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()])])
            ->reorderable('sort')->defaultSort('sort');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProductCategories::route('/'),
            'create' => Pages\CreateProductCategory::route('/create'),
            'edit' => Pages\EditProductCategory::route('/{record}/edit'),
        ];
    }
}
