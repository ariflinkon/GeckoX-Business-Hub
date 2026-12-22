<?php

namespace App\Filament\Resources\ProductNiches\Pages;

use App\Filament\Resources\ProductNiches\ProductNicheResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProductNiches extends ListRecords
{
    protected static string $resource = ProductNicheResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
