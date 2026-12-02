<?php

namespace App\Filament\Resources\Services\Pages;

use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListServices extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }
}
