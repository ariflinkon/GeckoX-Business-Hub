<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...OrderResource::orderActions(),
            OrderResource::trashActions()[0]->after(fn () => $this->redirect(static::getResource()::getUrl('index'))),
            Action::make('customerView')->label('Customer page')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(fn () => $this->record->statusUrl(), true),
        ];
    }
}
