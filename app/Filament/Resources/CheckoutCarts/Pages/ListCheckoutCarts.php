<?php

namespace App\Filament\Resources\CheckoutCarts\Pages;

use App\Filament\Pages\Settings\RecoverySettings;
use App\Filament\Resources\CheckoutCarts\CheckoutCartResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListCheckoutCarts extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = CheckoutCartResource::class;

    protected function getHeaderWidgets(): array
    {
        return CheckoutCartResource::getWidgets();
    }

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), Action::make('settings')->label('Reminder settings')->icon('heroicon-o-cog-6-tooth')->color('gray')->url(RecoverySettings::getUrl())];
    }
}
