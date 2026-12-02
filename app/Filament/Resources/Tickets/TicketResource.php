<?php

namespace App\Filament\Resources\Tickets;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Ticket;
use App\Support\AdminCache;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static string|UnitEnum|null $navigationGroup = 'People';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Support requests';

    protected static ?string $modelLabel = 'Support request';

    protected static ?string $recordTitleAttribute = 'subject';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columnSpanFull()->schema([
                Grid::make(4)->schema([
                    Select::make('status')->options(Ticket::STATUSES)->required()->native(false),
                    Select::make('priority')->options(['normal' => 'Normal', 'high' => 'Urgent'])->required()->native(false),
                    Select::make('assigned_to')->label('Handled by')->options(fn () => LeadResource::staff())->placeholder('Nobody yet'),
                    Select::make('category')->label('About')->options(Ticket::CATEGORIES)->required()->native(false),
                ]),
                TextInput::make('subject')->required(),
            ]),
            Section::make('Conversation')->columnSpanFull()->schema([
                Placeholder::make('thread')->hiddenLabel()->content(fn (?Ticket $record) => $record
                    ? new HtmlString(view('filament.tickets.thread', ['ticket' => $record->load('messages.user', 'user')])->render())
                    : null),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('subject')->searchable(['subject', 'number'])->weight('medium')->wrap()->limit(70)
                    ->description(fn (Ticket $r) => $r->number.' · '.(Ticket::CATEGORIES[$r->category] ?? $r->category).($r->license_id ? ' · '.$r->license_id : '')),
                TextColumn::make('user.name')->label('Customer')->description(fn (Ticket $r) => $r->user?->email)->searchable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Ticket::STATUSES[$state] ?? $state)->color(fn ($state) => Ticket::statusColor($state)),
                TextColumn::make('priority')->badge()->formatStateUsing(fn ($state) => $state === 'high' ? 'Urgent' : 'Normal')->color(fn ($state) => $state === 'high' ? 'danger' : 'gray'),
                TextColumn::make('assignee.name')->label('Handled by')->placeholder('—')->toggleable(),
                TextColumn::make('last_reply_at')->label('Last reply')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')->label('About')->options(Ticket::CATEGORIES),
                SelectFilter::make('assigned_to')->label('Handled by')->options(fn () => LeadResource::staff()),
            ])
            ->recordActions([EditAction::make()->label('Open')])
            ->recordUrl(fn (Ticket $r) => self::getUrl('edit', ['record' => $r]))
            ->defaultSort('last_reply_at', 'desc');
    }

    public static function getNavigationBadge(): ?string
    {
        $n = AdminCache::remember('badge:'.static::class, fn () => Ticket::where('status', 'open')->count());

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for our reply';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
