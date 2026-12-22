<?php

namespace App\Filament\Resources\Software\Pages;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Software\SoftwareResource;
use BackedEnum;

/** The same form as Catalog → Products, inside the project. Deleting a product stays in the list. */
class EditProject extends EditProduct
{
    use ShowsProject;

    protected static string $resource = SoftwareResource::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Product & packages';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
