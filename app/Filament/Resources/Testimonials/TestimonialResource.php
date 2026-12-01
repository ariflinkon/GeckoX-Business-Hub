<?php

namespace App\Filament\Resources\Testimonials;

use App\Models\Testimonial;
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

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-bottom-center-text';

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationParentItem = 'Case Studies';

    protected static ?int $navigationSort = 7;

    protected static ?string $modelLabel = 'Testimonial';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([TextInput::make('name')->required(), TextInput::make('company'), Select::make('division')->options(['studio' => 'Studio', 'technology' => 'Technology'])->placeholder('Both')->native(false)]),
            Fields::text('role', 'Role / title'),
            Fields::textarea('quote', 'Quote', true, 3),
            Grid::make(3)->schema([Fields::image('avatar', 'Photo', 'people'), Select::make('rating')->options([5 => '5', 4 => '4', 3 => '3'])->default(5)->native(false), Toggle::make('is_active')->label('Visible')->default(true)->inline(false)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')->disk('public_uploads')->circular()->label(''),
                TextColumn::make('name')->description(fn ($record) => $record->company)->searchable(),
                TextColumn::make('quote')->formatStateUsing(fn ($record) => \Illuminate\Support\Str::limit($record->tr('quote', 'en'), 80))->wrap(),
                IconColumn::make('is_active')->boolean()->label('Visible'),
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
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
