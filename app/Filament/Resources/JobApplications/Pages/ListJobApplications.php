<?php

namespace App\Filament\Resources\JobApplications\Pages;

use App\Filament\Resources\JobApplications\JobApplicationResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Resources\Pages\ListRecords;

class ListJobApplications extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = JobApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions()];
    }
}
