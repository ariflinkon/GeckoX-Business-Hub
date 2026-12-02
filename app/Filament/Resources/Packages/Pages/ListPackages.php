<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Support\HasSpreadsheets;
use App\Support\Sheets\Datasets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPackages extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = PackageResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Products('package'), 'plans' => new Datasets\Plans('package')];
    }
}
