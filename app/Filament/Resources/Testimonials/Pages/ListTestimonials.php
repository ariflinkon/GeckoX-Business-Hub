<?php

namespace App\Filament\Resources\Testimonials\Pages;

use App\Filament\Resources\Testimonials\TestimonialResource;
use App\Filament\Support\HasSpreadsheets;
use App\Support\Sheets\Datasets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTestimonials extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = TestimonialResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Testimonials];
    }
}
