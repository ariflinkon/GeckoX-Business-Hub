<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Filament\Resources\Licenses\LicenseResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListLicenses extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->spreadsheetActions(),
            Action::make('server')->label('Open license server')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn () => route('license-server'), shouldOpenInNewTab: true),
        ];
    }
}
