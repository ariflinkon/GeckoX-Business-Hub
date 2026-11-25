<?php

namespace App\Filament\Resources\CareerOpenings\Pages;

use App\Filament\Resources\CareerOpenings\CareerOpeningResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareerOpening extends EditRecord
{
    protected static string $resource = CareerOpeningResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
