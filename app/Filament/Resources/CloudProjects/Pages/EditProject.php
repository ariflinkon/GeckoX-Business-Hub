<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Filament\Resources\CloudProjects\CloudProjectResource;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\ProductResource;
use BackedEnum;

/** The same form as Catalog → Products, inside the project. Deleting a product stays in Catalog. */
class EditProject extends EditProduct
{
    use ShowsProject;

    protected static string $resource = CloudProjectResource::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Product & packages';

    protected function getHeaderActions(): array
    {
        return [];
    }

    /** Stay here, unless the change took the product out of the cloud projects. */
    protected function getRedirectUrl(): ?string
    {
        return CloudProjectResource::getEloquentQuery()->whereKey($this->getRecord()->getKey())->exists() ? null : ProductResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
