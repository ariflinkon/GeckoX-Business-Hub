<?php

namespace App\Filament\Resources\Services;

use App\Models\Service;
use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Service';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Grid::make(3)->schema([Fields::division(), Fields::slug(), Select::make('icon')->options(Fields::heroicons())->searchable()]),
                Fields::text('title', 'Service name', true),
                Fields::textarea('excerpt', 'Short description (cards & top of page)', true, 2),
                Fields::rich('body', 'Full description'),
            ]),
            Section::make('What is included')->schema([
                Repeater::make('features')->label('Included items')->schema([Fields::text('title', 'Item', true), Fields::text('text', 'Detail')])->collapsible()->collapsed()->itemLabel(fn (array $state) => $state['title']['en'] ?? null)->defaultItems(0),
                Fields::lines('deliverables', 'Deliverables (sidebar)'),
            ])->collapsible(),
            Section::make('Price')->schema([
                Grid::make(3)->schema([
                    TextInput::make('starting_price')->label('Starting price (৳)')->numeric()->prefix('৳'),
                    TextInput::make('price_note.en')->label('Price note · English')->placeholder('per month + ad spend'),
                    TextInput::make('price_note.bn')->label('Price note · বাংলা'),
                    Select::make('product_id')->label('Package sold on this page')
                        ->helperText('Pick a product of type "Package". Its active plans appear on the service page with a Buy button. Leave empty for quote-only services.')
                        ->relationship('package', 'slug', fn ($query) => $query->where('type', 'package'))
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->tr('name', 'en'))->searchable()->preload()
                        ->columnSpanFull(),
                ]),
            ])->collapsible(),
            Section::make('FAQ')->schema([Fields::faqs()])->collapsible()->collapsed(),
            Fields::seo(),
            Grid::make(3)->schema([Toggle::make('is_active')->label('Visible')->default(true), Toggle::make('is_featured')->label('Featured'), TextInput::make('sort')->numeric()->default(0)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->formatStateUsing(fn ($record) => $record->tr('title', 'en'))->description(fn ($record) => $record->tr('title', 'bn'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))->wrap(),
                TextColumn::make('division')->badge()->color(fn ($state) => $state === 'studio' ? 'warning' : 'info'),
                TextColumn::make('starting_price')->money('BDT')->label('From'),
                IconColumn::make('is_featured')->boolean()->label('Featured'),
                IconColumn::make('is_active')->boolean()->label('Visible'),
            ])
            ->filters([
                SelectFilter::make('division')->options(['studio' => 'Studio', 'technology' => 'Technology']),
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
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
