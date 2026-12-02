<?php

namespace App\Filament\Resources\WhatsappMessages;

use App\Filament\Resources\SmsMessages\SmsMessageResource;
use BackedEnum;

/** WhatsApp outbox: the WhatsApp messages in the shared queue, under WhatsApp servers in the menu. */
class WhatsappMessageResource extends SmsMessageResource
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationParentItem = 'WhatsApp servers';

    protected static ?int $navigationSort = 23;

    protected static ?string $modelLabel = 'WhatsApp message';

    protected static ?string $pluralModelLabel = 'WhatsApp outbox';

    protected static ?string $slug = 'whatsapp-outbox';

    protected static string $channel = 'whatsapp';

    public static function getPages(): array
    {
        return ['index' => Pages\ListWhatsappMessages::route('/')];
    }
}
