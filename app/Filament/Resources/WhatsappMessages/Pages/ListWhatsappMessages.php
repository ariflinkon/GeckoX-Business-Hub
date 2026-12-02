<?php

namespace App\Filament\Resources\WhatsappMessages\Pages;

use App\Filament\Resources\SmsMessages\Pages\ListSmsMessages;
use App\Filament\Resources\WhatsappMessages\WhatsappMessageResource;

class ListWhatsappMessages extends ListSmsMessages
{
    protected static string $resource = WhatsappMessageResource::class;
}
