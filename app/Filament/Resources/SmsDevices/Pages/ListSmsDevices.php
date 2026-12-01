<?php

namespace App\Filament\Resources\SmsDevices\Pages;

use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use Filament\Resources\Pages\ListRecords;

class ListSmsDevices extends ListRecords
{
    protected static string $resource = SmsDeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [\Filament\Actions\CreateAction::make()->label('Add phone')];
    }

}
