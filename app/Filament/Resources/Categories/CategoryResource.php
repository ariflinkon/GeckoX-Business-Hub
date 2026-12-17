<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Support\Fields;
use App\Models\Category;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Content';

    protected static ?string $navigationParentItem = 'Blog Posts';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Blog category';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('name', 'Name', true),
            Grid::make(2)->schema([Fields::slug('name.en'), TextInput::make('sort')->numeric()->default(0)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->state(fn ($record) => $record->tr('name', 'en'))->description(fn ($record) => $record->tr('name', 'bn')),
                TextColumn::make('slug'),
                TextColumn::make('posts_count')->counts('posts')->label('Posts'),
            ])
            ->filters([

            ])
            ->recordActions([
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->reorderable('sort')->defaultSort('sort');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
