<?php

namespace App\Filament\Resources\ProductNiches;

use App\Filament\Support\Fields;
use App\Models\ProductNiche;
use App\Support\MegaMenuDefaults;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Engineering, Medical, Shops… The headings inside each category of the Products mega menu, and a filter on /products. */
class ProductNicheResource extends Resource
{
    protected static ?string $model = ProductNiche::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationParentItem = 'Products';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Product niche';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Name', true),
            Grid::make(3)->schema([
                Fields::slug('name.en'),
                Select::make('icon')->searchable()->native(false)->allowHtml()->options(MegaMenuDefaults::iconOptions()),
                TextInput::make('sort')->numeric()->default(0),
            ]),
            Toggle::make('is_active')->label('Visible')->default(true)
                ->helperText('A niche shows in the Products menu as soon as it has a visible product. Products of a hidden niche are listed last, under "Other software".'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->state(fn ($record) => $record->tr('name', 'en'))->description(fn ($record) => $record->tr('name', 'bn')),
                TextColumn::make('slug'),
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
            'index' => Pages\ListProductNiches::route('/'),
            'create' => Pages\CreateProductNiche::route('/create'),
            'edit' => Pages\EditProductNiche::route('/{record}/edit'),
        ];
    }
}
