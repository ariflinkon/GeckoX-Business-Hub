<?php

namespace App\Filament\Resources\ServiceOrders\Pages;

use App\Filament\Resources\Orders\Pages\EditOrder;
use App\Filament\Resources\ServiceOrders\ServiceOrderResource;

class EditServiceOrder extends EditOrder
{
    protected static string $resource = ServiceOrderResource::class;
}
