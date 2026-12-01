<?php

namespace App\Filament\Resources\SmsDevices\Pages;

use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use Filament\Resources\Pages\EditRecord;

class EditSmsDevice extends EditRecord
{
    protected static string $resource = SmsDeviceResource::class;


    protected function getHeaderActions(): array
    {
        return [SmsDeviceResource::pairAction(), \Filament\Actions\DeleteAction::make()];
    }
}
