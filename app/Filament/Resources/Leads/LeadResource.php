<?php

namespace App\Filament\Resources\Leads;

use App\Models\Lead;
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

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Marketing';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Lead';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([TextInput::make('name')->required(), TextInput::make('phone'), TextInput::make('email')->email()]),
            Grid::make(3)->schema([TextInput::make('company'), TextInput::make('service_interest'), TextInput::make('budget')]),
            Textarea::make('message')->rows(4),
            Grid::make(2)->schema([
                Select::make('status')->options(['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost'])->default('new')->native(false),
                TextInput::make('source')->disabled(),
            ]),
            Textarea::make('notes')->label('Internal notes')->rows(3),
            KeyValue::make('utm')->label('Campaign data (UTM / click IDs)')->disabled(),
            TextInput::make('page_url')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn ($record) => $record->phone)->searchable(['name', 'phone', 'email', 'company']),
                TextColumn::make('service_interest')->label('Interested in')->wrap()->placeholder('—'),
                TextColumn::make('utm.campaign')->label('Campaign')->placeholder('direct')->badge()->color('gray'),
                TextColumn::make('status')->badge()->color(fn ($state) => match ($state) { 'new' => 'warning', 'won' => 'success', 'lost' => 'danger', default => 'info' }),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost']),
                SelectFilter::make('division')->options(['studio' => 'Studio', 'technology' => 'Technology']),
            ])
            ->recordActions([
                Actions\Action::make('whatsapp')->icon('heroicon-o-chat-bubble-left-ellipsis')->color('success')->visible(fn ($record) => (bool) $record->phone)
                    ->url(fn ($record) => 'https://wa.me/'.preg_replace('/^0/', '880', preg_replace('/\D/', '', $record->phone)), true),
                Actions\EditAction::make(),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->defaultSort('created_at', 'desc');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = \App\Models\Lead::where('status', 'new')->count();

        return $n ? (string) $n : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'create' => Pages\CreateLead::route('/create'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }
}
