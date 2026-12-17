<?php

namespace App\Filament\Resources\SmsDevices\Widgets;

use App\Filament\Resources\SmsDevices\SmsDeviceResource;
use App\Models\SmsDevice;
use Filament\Actions\Action;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * The WhatsApp numbers or SMS phones, listed inside Outreach → Channel Settings (WhatsApp / SMS tab), with buttons to add,
 * link, pair and edit them. Replaces the separate "SMS & WhatsApp senders" menu item.
 */
class SendersTable extends TableWidget
{
    public string $channel = 'whatsapp';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $wa = $this->channel === 'whatsapp';

        return $table
            ->query(SmsDevice::query()->where('channel', $this->channel))
            ->heading($wa ? 'WhatsApp numbers' : 'SMS phones')
            ->description($wa ? 'Your own WhatsApp numbers that send the messages. Add one, then press "Link WhatsApp" and scan the QR.'
                : 'Android phones with the GeckoX SMS app. Each sends through its own SIM.')
            ->columns(SmsDeviceResource::columns())
            ->recordActions(SmsDeviceResource::rowActions())
            ->headerActions([
                Action::make('add')->label($wa ? 'Add WhatsApp number' : 'Add SMS phone')->icon('heroicon-m-plus')
                    ->url(SmsDeviceResource::getUrl('create', ['tab' => $this->channel])),
            ])
            ->paginated(false)
            ->emptyStateHeading($wa ? 'No WhatsApp number yet' : 'No SMS phone yet')
            ->emptyStateDescription($wa ? 'Add your WhatsApp number to send order updates and campaigns from it.' : 'Install the GeckoX SMS app on an Android phone, add it here and pair it with the QR.');
    }
}
