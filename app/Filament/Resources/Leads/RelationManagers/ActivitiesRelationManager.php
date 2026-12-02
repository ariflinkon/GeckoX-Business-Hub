<?php

namespace App\Filament\Resources\Leads\RelationManagers;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\LeadActivity;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'History';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => LeadActivity::TYPES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'stage' => 'gray', 'quote' => 'violet', 'call' => 'info', 'whatsapp' => 'success', 'meeting' => 'warning', default => 'primary'
                    }),
                TextColumn::make('body')->label('What happened')->wrap(),
                TextColumn::make('user.name')->label('By')->placeholder('System'),
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, g:i a')->description(fn ($r) => $r->created_at?->diffForHumans()),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->headerActions([
                Action::make('log')->label('Log a call or note')->icon('heroicon-o-pencil-square')
                    ->schema(LeadResource::logFields())
                    ->action(function (array $data) {
                        LeadResource::saveLog($this->getOwnerRecord(), $data);
                        $this->dispatch('refresh');
                    }),
            ])
            ->recordActions([
                DeleteAction::make()->label('')->visible(fn (LeadActivity $r) => ! in_array($r->type, ['stage', 'quote'], true)),
            ])
            ->emptyStateHeading('Nothing logged yet')
            ->emptyStateDescription('Log each call, WhatsApp chat or meeting so anyone can pick up where you left off.');
    }
}
