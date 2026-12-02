<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Pages\Settings\MarketingSettings;
use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBroadcasts extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = BroadcastResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->spreadsheetActions(),
            Action::make('settings')->label('E-mail settings')->icon('heroicon-o-cog-6-tooth')->color('gray')->url(MarketingSettings::getUrl()),
            CreateAction::make()->label('New campaign'),
        ];
    }
}
