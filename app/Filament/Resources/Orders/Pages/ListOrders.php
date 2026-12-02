<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

class ListOrders extends ListRecords
{
    use HasSpreadsheets;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), ...parent::getHeaderActions()];
    }

    protected static string $resource = OrderResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'verify' => Tab::make('To verify')->modifyQueryUsing(fn ($query) => $query->where('payment_method', 'manual')->where('payment_status', 'pending')),
            'license' => Tab::make(static::$resource::KIND === 'service' ? 'In progress' : 'Waiting for license')->modifyQueryUsing(fn ($query) => $query->where('payment_status', 'paid')->where('status', 'processing')),
            'paid' => Tab::make('Paid')->modifyQueryUsing(fn ($query) => $query->where('payment_status', 'paid')),
            'deleted' => Tab::make('Deleted')->icon('heroicon-o-trash')->modifyQueryUsing(fn ($query) => $query->onlyTrashed()),
        ];
    }
}
