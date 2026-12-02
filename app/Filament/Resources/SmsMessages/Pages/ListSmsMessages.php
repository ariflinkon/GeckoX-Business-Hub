<?php

namespace App\Filament\Resources\SmsMessages\Pages;

use App\Filament\Resources\SmsMessages\SmsMessageResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Resources\Pages\ListRecords;

class ListSmsMessages extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = SmsMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), static::getResource()::sendAction()];
    }
}
