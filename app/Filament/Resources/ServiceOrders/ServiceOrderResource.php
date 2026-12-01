<?php

namespace App\Filament\Resources\ServiceOrders;

use App\Filament\Resources\Orders\OrderResource;
use BackedEnum;

/** Orders for service packages and quotation payments, listed apart from software sales. */
class ServiceOrderResource extends OrderResource
{
    public const KIND = 'service';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Service orders';

    protected static ?string $modelLabel = 'Service order';

    protected static ?string $slug = 'service-orders';

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServiceOrders::route('/'),
            'edit' => Pages\EditServiceOrder::route('/{record}/edit'),
        ];
    }
}
