<?php

namespace App\Filament\Resources\CareerOpenings;

use App\Models\CareerOpening;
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

class CareerOpeningResource extends Resource
{
    protected static ?string $model = CareerOpening::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Job opening';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Fields::text('title', 'Job title', true),
            Grid::make(4)->schema([Fields::slug(), TextInput::make('department'), TextInput::make('location')->default('Dhaka (on-site)'), Select::make('employment_type')->options(['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'internship' => 'Internship', 'remote' => 'Remote'])->default('full_time')->native(false)]),
            Fields::textarea('summary', 'Summary', false, 2),
            Fields::rich('description', 'Description'),
            Grid::make(2)->schema([DatePicker::make('deadline'), Toggle::make('is_active')->label('Open')->default(true)->inline(false)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Title')->formatStateUsing(fn ($record) => $record->tr('title', 'en'))->description(fn ($record) => $record->tr('title', 'bn'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))->wrap(),
                TextColumn::make('department'),
                TextColumn::make('applications_count')->counts('applications')->label('Applications'),
                TextColumn::make('deadline')->date(),
                IconColumn::make('is_active')->boolean()->label('Open'),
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
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCareerOpenings::route('/'),
            'create' => Pages\CreateCareerOpening::route('/create'),
            'edit' => Pages\EditCareerOpening::route('/{record}/edit'),
        ];
    }
}
