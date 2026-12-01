<?php

namespace App\Filament\Resources\Licenses\Pages;

use App\Filament\Resources\Licenses\LicenseResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListLicenses extends ListRecords
{
    protected static string $resource = LicenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('server')->label('Open license server')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn () => route('license-server'), shouldOpenInNewTab: true),
        ];
    }
}
