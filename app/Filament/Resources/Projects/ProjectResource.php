<?php

namespace App\Filament\Resources\Projects;

use App\Models\Project;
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

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trophy';

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Case study';

    protected static ?string $recordTitleAttribute = 'slug';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->schema([
                Grid::make(3)->schema([Fields::division(), Fields::slug(), TextInput::make('client')]),
                Fields::text('title', 'Title', true),
                Fields::text('industry', 'Industry'),
                Fields::textarea('summary', 'Summary', false, 2),
                Fields::rich('body', 'Story'),
                Repeater::make('results')->label('Key results (shown on cards)')->schema([
                    Grid::make(3)->schema([TextInput::make('value')->required()->placeholder('3.4×'), TextInput::make('label.en')->label('Label · English')->required()->placeholder('Return on ad spend'), TextInput::make('label.bn')->label('Label · বাংলা')]),
                ])->defaultItems(0)->maxItems(4),
                Grid::make(2)->schema([Fields::image('cover', 'Cover image', 'work'), TextInput::make('url')->url()->label('Live link')]),
                FileUpload::make('gallery')->multiple()->image()->disk('public_uploads')->directory('work')->reorderable()->panelLayout('grid')
                    ->saveUploadedFileUsing(fn (FileUpload $component, $file) => ($path = $component->saveUploadedFile($file)) ? \App\Support\ImageOptimizer::optimize($component->getDisk(), $path) : null),
            ]),
            Fields::seo(),
            Grid::make(3)->schema([Toggle::make('is_active')->label('Visible')->default(true), Toggle::make('is_featured')->label('Featured'), TextInput::make('sort')->numeric()->default(0)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover')->disk('public_uploads')->label(''),                TextColumn::make('title')->label('Title')->formatStateUsing(fn ($record) => $record->tr('title', 'en'))->description(fn ($record) => $record->tr('title', 'bn'))->searchable(query: fn ($query, $search) => $query->where('title', 'like', "%{$search}%"))->wrap(),
                TextColumn::make('client'),
                TextColumn::make('division')->badge(),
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
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}
