<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Support\Fields;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Website & Content';

    protected static ?string $navigationParentItem = 'Website pages';

    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'FAQ';

    protected static ?string $recordTitleAttribute = 'id';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('group')->options(['general' => 'General', 'studio' => 'Studio (marketing)', 'technology' => 'Technology (development)', 'billing' => 'Billing & licenses'])->default('general')->required()->native(false),
            Fields::text('question', 'Question', true),
            Fields::textarea('answer', 'Answer', true, 4),
            Toggle::make('is_active')->label('Visible')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('question')->state(fn ($record) => $record->tr('question', 'en'))->wrap(),
                TextColumn::make('group')->badge(),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('group')->options(['general' => 'General', 'studio' => 'Studio', 'technology' => 'Technology', 'billing' => 'Billing']),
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
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
        ];
    }
}
