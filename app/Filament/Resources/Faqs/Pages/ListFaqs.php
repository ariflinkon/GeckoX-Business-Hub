<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Support\HasSpreadsheets;
use App\Support\Sheets\Datasets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaqs extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = FaqResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Faqs];
    }
}
