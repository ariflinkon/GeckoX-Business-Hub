<?php

namespace App\Filament\Resources\ProductNiches\Pages;

use App\Filament\Resources\ProductNiches\ProductNicheResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProductNiche extends EditRecord
{
    protected static string $resource = ProductNicheResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
