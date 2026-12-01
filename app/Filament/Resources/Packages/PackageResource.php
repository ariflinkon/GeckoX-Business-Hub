<?php

namespace App\Filament\Resources\Packages;

use App\Filament\Resources\Products\ProductResource;
use BackedEnum;
use UnitEnum;

/**
 * Service packages (marketing and development work sold at a fixed price), kept apart from software products.
 * Same table as products (type = package), with the software-only parts (category, license, downloads) hidden.
 */
class PackageResource extends ProductResource
{
    public const TYPE = 'package';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?string $navigationParentItem = 'Services';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Service packages';

    protected static ?string $modelLabel = 'Service package';

    protected static ?string $slug = 'packages';

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
