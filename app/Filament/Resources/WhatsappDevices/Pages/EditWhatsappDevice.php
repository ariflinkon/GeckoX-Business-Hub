<?php

namespace App\Filament\Resources\WhatsappDevices\Pages;

use App\Filament\Resources\SmsDevices\Pages\EditSmsDevice;
use App\Filament\Resources\WhatsappDevices\WhatsappDeviceResource;

class EditWhatsappDevice extends EditSmsDevice
{
    protected static string $resource = WhatsappDeviceResource::class;
}
