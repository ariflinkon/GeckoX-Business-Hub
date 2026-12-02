<?php

namespace App\Filament\Resources\WhatsappDevices;

use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use BackedEnum;

/** WhatsApp servers: the owner's own WhatsApp server, paired and fed exactly like an SMS phone, listed on its own. */
class WhatsappDeviceResource extends SmsDeviceResource
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 22;

    protected static ?string $modelLabel = 'WhatsApp server';

    protected static ?string $navigationLabel = 'WhatsApp servers';

    protected static ?string $slug = 'whatsapp-servers';

    protected static string $channel = 'whatsapp';

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWhatsappDevices::route('/'),
            'create' => Pages\CreateWhatsappDevice::route('/create'),
            'edit' => Pages\EditWhatsappDevice::route('/{record}/edit'),
        ];
    }
}
