<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\HasSpreadsheets;
use App\Models\Ticket;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTickets extends ListRecords
{
    use HasSpreadsheets;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), ...parent::getHeaderActions()];
    }

    protected static string $resource = TicketResource::class;

    public function getTabs(): array
    {
        return [
            'active' => Tab::make('Not solved')->modifyQueryUsing(fn (Builder $query) => $query->where('status', '!=', 'closed')),
            'open' => Tab::make('Waiting for us')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'open'))
                ->badge(Ticket::where('status', 'open')->count() ?: null)->badgeColor('warning'),
            'answered' => Tab::make('Waiting for customer')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'answered')),
            'closed' => Tab::make('Solved')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'closed')),
            'all' => Tab::make('All'),
        ];
    }
}
