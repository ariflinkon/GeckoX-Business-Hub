<?php

namespace App\Filament\Resources\ServiceOrders\Pages;

use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\ServiceOrders\ServiceOrderResource;

class ListServiceOrders extends ListOrders
{
    protected static string $resource = ServiceOrderResource::class;
}
