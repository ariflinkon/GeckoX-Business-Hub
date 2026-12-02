<?php

namespace App\Filament\Resources\Segments\Pages;

use App\Filament\Resources\Segments\SegmentResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSegments extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = SegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }
}
