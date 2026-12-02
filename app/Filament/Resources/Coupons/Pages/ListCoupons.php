<?php

namespace App\Filament\Resources\Coupons\Pages;

use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Support\HasSpreadsheets;
use App\Support\Sheets\Datasets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCoupons extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = CouponResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Coupons];
    }
}
