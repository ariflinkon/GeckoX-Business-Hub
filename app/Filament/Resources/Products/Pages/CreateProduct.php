<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\Pages\Concerns\PushesToLicensePanel;
use App\Filament\Resources\Products\ProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    use PushesToLicensePanel;

    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        $this->pushToLicensePanel();
    }

    /** Back to the Products list after "Create". */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
