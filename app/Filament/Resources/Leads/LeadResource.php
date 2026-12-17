<?php

namespace App\Filament\Resources\Leads;

use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static string|UnitEnum|null $navigationGroup = 'Sales & Orders';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Lead';

    protected static ?string $navigationLabel = 'Leads & deals';

    protected static ?string $recordTitleAttribute = 'name';

    public static function staff(): array
    {
        return User::whereIn('role', ['admin', 'editor'])->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Person')->columnSpanFull()->schema([
                Grid::make(3)->schema([TextInput::make('name')->required(), TextInput::make('phone')->tel(), TextInput::make('email')->email()]),
                Grid::make(3)->schema([TextInput::make('company'), TextInput::make('service_interest')->label('Interested in'), TextInput::make('budget')->label('Budget they gave')]),
                Textarea::make('message')->label('What they wrote')->rows(3),
            ]),
            Section::make('Deal')->columnSpanFull()->schema([
                Grid::make(3)->schema([
                    Select::make('status')->label('Stage')->options(Lead::STAGES)->default('new')->native(false)->required()->live(),
                    TextInput::make('value')->label('Deal value')->numeric()->prefix('৳')->helperText('What you expect to bill. Used in the pipeline total.'),
                    Select::make('assigned_to')->label('Handled by')->options(fn () => static::staff())->placeholder('Nobody yet'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('next_action')->label('Next step')->placeholder('Call about the quote')->columnSpan(2),
                    DateTimePicker::make('next_action_at')->label('When')->seconds(false)->native(false),
                ]),
                TextInput::make('lost_reason')->label('Why it was lost')->visible(fn (Get $get) => $get('status') === 'lost')
                    ->datalist(['Price too high', 'Chose another company', 'No reply', 'Not ready yet', 'Not a fit']),
                Textarea::make('notes')->label('Internal notes')->rows(3),
            ]),
            Section::make('Where they came from')->columnSpanFull()->collapsed()->schema([
                Grid::make(2)->schema([TextInput::make('source')->disabled(), TextInput::make('page_url')->label('Page')->disabled()]),
                KeyValue::make('utm')->label('Campaign data (UTM / click IDs)')->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn (Lead $r) => trim($r->company.' '.$r->phone))->searchable(['name', 'phone', 'email', 'company'])->weight('medium'),
                TextColumn::make('service_interest')->label('Interested in')->wrap()->limit(40)->placeholder('—'),
                TextColumn::make('status')->label('Stage')->badge()->formatStateUsing(fn ($state) => Lead::STAGES[$state] ?? $state)->color(fn ($state) => Lead::stageColor($state))->sortable(),
                TextColumn::make('value')->label('Value')->money('BDT')->placeholder('—')->sortable()->alignEnd(),
                TextColumn::make('next_action_at')->label('Next step')->dateTime('d M, g:i a')->sortable()->placeholder('—')
                    ->description(fn (Lead $r) => $r->next_action)
                    ->color(fn (Lead $r) => $r->isOverdue() ? 'danger' : ($r->next_action_at?->isToday() ? 'warning' : null)),
                TextColumn::make('assignee.name')->label('Handled by')->placeholder('—')->toggleable(),
                TextColumn::make('utm.campaign')->label('Campaign')->placeholder('direct')->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Came in')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Stage')->options(Lead::STAGES)->multiple(),
                SelectFilter::make('assigned_to')->label('Handled by')->options(fn () => static::staff()),
                SelectFilter::make('source')->options(fn () => Lead::query()->distinct()->pluck('source', 'source')->all()),
                Filter::make('mine')->label('Only mine')->query(fn (Builder $query) => $query->where('assigned_to', auth()->id())),
            ])
            ->recordActions([
                Actions\Action::make('log')->label('Log')->icon('heroicon-o-pencil-square')->color('gray')
                    ->modalHeading(fn (Lead $r) => 'Log contact with '.$r->name)
                    ->schema(static::logFields())
                    ->action(fn (Lead $record, array $data) => static::saveLog($record, $data)),
                Actions\Action::make('whatsapp')->label('')->tooltip('WhatsApp')->icon('heroicon-o-chat-bubble-left-ellipsis')->color('success')->visible(fn ($record) => (bool) $record->phone)
                    ->url(fn ($record) => 'https://wa.me/'.preg_replace('/^0/', '880', preg_replace('/\D/', '', $record->phone)), true),
                Actions\EditAction::make()->label(''),
            ])
            ->toolbarActions([
                Actions\BulkActionGroup::make([
                    Actions\BulkAction::make('stage')->label('Move to stage')->icon('heroicon-o-arrow-right-circle')
                        ->schema([Select::make('status')->label('Stage')->options(Lead::STAGES)->required()])
                        ->action(fn ($records, array $data) => $records->each->update(['status' => $data['status']])),
                    Actions\BulkAction::make('assign')->label('Hand over to')->icon('heroicon-o-user')
                        ->schema([Select::make('assigned_to')->label('Person')->options(fn () => static::staff())->required()])
                        ->action(fn ($records, array $data) => $records->each->update(['assigned_to' => $data['assigned_to']])),
                    Actions\DeleteBulkAction::make(),
                ]),
            ])->defaultSort('created_at', 'desc');
    }

    /** Fields for "log a call / note", shared by the list, the board and the lead page. */
    public static function logFields(): array
    {
        return [
            Select::make('type')->label('What happened')->options(array_diff_key(LeadActivity::TYPES, ['stage' => 1, 'quote' => 1]))->default('call')->required()->native(false),
            Textarea::make('body')->label('Notes')->rows(3)->required(),
            Grid::make(2)->schema([
                Select::make('status')->label('Move to stage')->options(Lead::STAGES)->placeholder('Keep as it is'),
                DateTimePicker::make('next_action_at')->label('Follow up on')->seconds(false)->native(false),
            ]),
            TextInput::make('next_action')->label('Next step')->placeholder('Send the quotation'),
        ];
    }

    public static function saveLog(Lead $lead, array $data): void
    {
        $lead->log($data['type'], $data['body']);
        $lead->update(array_filter([
            'status' => $data['status'] ?? null,
            'next_action_at' => $data['next_action_at'] ?? null,
            'next_action' => $data['next_action'] ?? null,
        ]) + ($lead->status === 'new' && empty($data['status']) ? ['status' => 'contacted'] : []));
        Notification::make()->title('Saved')->success()->send();
    }

    public static function getRelations(): array
    {
        return [RelationManagers\ActivitiesRelationManager::class];
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => Lead::where('status', 'new')->count() + Lead::query()->followUpDue()->where('status', '!=', 'new')->count());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New leads and follow-ups due today';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLeads::route('/'),
            'board' => Pages\LeadBoard::route('/board'),
            'create' => Pages\CreateLead::route('/create'),
            'edit' => Pages\EditLead::route('/{record}/edit'),
        ];
    }
}
