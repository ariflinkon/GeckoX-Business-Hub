<?php

namespace App\Filament\Resources\JobApplications;

use App\Models\JobApplication;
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

class JobApplicationResource extends Resource
{
    protected static ?string $model = JobApplication::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?string $navigationParentItem = 'Job Openings';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Job application';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([TextInput::make('name')->disabled(), TextInput::make('email')->disabled(), TextInput::make('phone')->disabled()]),
            TextInput::make('portfolio_url')->disabled(),
            Textarea::make('cover_letter')->disabled()->rows(5),
            Select::make('status')->options(['new' => 'New', 'shortlisted' => 'Shortlisted', 'interview' => 'Interview', 'rejected' => 'Rejected', 'hired' => 'Hired'])->native(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn ($record) => $record->email)->searchable(),
                TextColumn::make('opening.slug')->label('Job'),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([

            ])
            ->recordActions([
                Actions\Action::make('cv')->label('CV')->icon('heroicon-o-arrow-down-tray')->visible(fn ($record) => (bool) $record->cv)->action(fn ($record) => \Illuminate\Support\Facades\Storage::disk('local')->download($record->cv)),
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJobApplications::route('/'),
            'edit' => Pages\EditJobApplication::route('/{record}/edit'),
        ];
    }
}
