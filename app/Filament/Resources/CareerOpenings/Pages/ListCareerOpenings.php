<?php

namespace App\Filament\Resources\CareerOpenings\Pages;

use App\Filament\Resources\CareerOpenings\CareerOpeningResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCareerOpenings extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = CareerOpeningResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }
}
