<?php

namespace App\Filament\Resources\WhatsappDevices\Pages;

use App\Filament\Resources\SmsDevices\Pages\CreateSmsDevice;
use App\Filament\Resources\WhatsappDevices\WhatsappDeviceResource;

class CreateWhatsappDevice extends CreateSmsDevice
{
    protected static string $resource = WhatsappDeviceResource::class;
}
