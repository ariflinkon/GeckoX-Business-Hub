<?php

namespace App\Filament\Resources\WhatsappDevices\Pages;

use App\Filament\Resources\SmsDevices\Pages\ListSmsDevices;
use App\Filament\Resources\WhatsappDevices\WhatsappDeviceResource;

class ListWhatsappDevices extends ListSmsDevices
{
    protected static string $resource = WhatsappDeviceResource::class;
}
