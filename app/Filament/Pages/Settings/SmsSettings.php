<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;

class SmsSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationLabel = 'SMS & WhatsApp';

    protected static ?string $title = 'SMS & WhatsApp (own phones and own WhatsApp server)';

    protected static ?int $navigationSort = 7;

    public static function group(): string
    {
        return 'sms';
    }

    protected function fields(): array
    {
        $vars = 'Placeholders: {name} {order} {amount} {product} {portal} · expiry: {product} {date} {link}';

        return [
            Section::make('Gateway')->description('SMS go out from your own Android phones (GeckoX SMS app): add and pair them in Marketing → SMS & WhatsApp → SMS phones. WhatsApp messages go out from your own WhatsApp server: add and pair it in Marketing → SMS & WhatsApp → WhatsApp servers. Delivery, seen and click reports are on Marketing → SMS & WhatsApp. Neither is used for sign-up or sign-in.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Send SMS'),
                    Toggle::make('whatsapp_enabled')->label('Send WhatsApp messages')
                        ->helperText('Through your own WhatsApp server (Marketing → SMS & WhatsApp → WhatsApp servers). Same limits, quiet hours and STOP list as SMS. See docs/whatsapp-gateway-api.md.'),
                ]),
                Grid::make(4)->schema([
                    TextInput::make('poll_seconds')->label('Phone checks for new SMS every (seconds)')->numeric()->minValue(5)->maxValue(300),
                    TextInput::make('claim_batch')->label('SMS per check')->numeric()->minValue(1)->maxValue(50),
                    TextInput::make('send_gap_ms')->label('Gap between two SMS (ms)')->numeric()->minValue(500),
                    TextInput::make('heartbeat_seconds')->label('Status update every (seconds)')->numeric()->minValue(30),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('claim_timeout_minutes')->label('Re-queue if no report after (min)')->numeric()->minValue(1),
                    TextInput::make('max_attempts')->label('Tries per SMS')->numeric()->minValue(1)->maxValue(10),
                    TextInput::make('ttl_hours')->label('Give up after (hours)')->numeric()->minValue(1),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('default_per_minute')->label('New phone: SMS per minute')->numeric()->minValue(1)
                        ->helperText('Operators block SIMs that send too fast. 4–8 per minute is safe for most BD SIMs.'),
                    TextInput::make('default_per_day')->label('New phone: SMS per day')->numeric()->minValue(1),
                    TextInput::make('whatsapp_per_minute')->label('New WhatsApp server: messages per minute')->numeric()->minValue(1)
                        ->helperText('WhatsApp bans numbers that send bulk messages fast. Start low.'),
                    TextInput::make('whatsapp_per_day')->label('New WhatsApp server: messages per day')->numeric()->minValue(1),
                    TextInput::make('pairing_minutes')->label('Pairing code valid for (min)')->numeric()->minValue(1),
                    TextInput::make('whatsapp_node_path')->label('Node.js for the built-in WhatsApp server (optional)')->placeholder('found automatically')
                        ->helperText('Only if the server cannot find Node.js 20+ by itself, e.g. /opt/alt/alt-nodejs22/root/usr/bin/node.')
                        ->rules(['nullable', 'regex:/^\\/[A-Za-z0-9._\\/-]+$/'])->columnSpan(2),
                ]),
            ]),
            Section::make('Marketing SMS')->description('Only to people who did not reply STOP. Not sent during quiet hours.')->schema([
                Grid::make(2)->schema([
                    TimePicker::make('quiet_from')->label('Quiet hours from')->seconds(false),
                    TimePicker::make('quiet_to')->label('Quiet hours until')->seconds(false),
                ]),
                Grid::make(2)->schema([
                    TextInput::make('stop_keywords')->label('Opt-out words (comma separated)'),
                    TextInput::make('start_keywords')->label('Opt-in again words'),
                ]),
                Fields::text('marketing_footer', 'Added under every marketing SMS'),
            ]),
            Section::make('Automatic SMS and WhatsApp (off unless you switch them on)')->description($vars)->schema([
                Grid::make(3)->schema([
                    Toggle::make('templates.order_paid.enabled')->label('After payment'),
                    Toggle::make('templates.order_paid.sms')->label('by SMS')->default(true),
                    Toggle::make('templates.order_paid.whatsapp')->label('by WhatsApp'),
                ]),
                Fields::textarea('templates.order_paid.text', 'Payment received', false, 2),
                Grid::make(2)->schema([
                    Toggle::make('templates.license_expiring.enabled')->label('Before a license ends')->inline(false),
                    TextInput::make('reminder_days')->label('Days before the end (comma separated)')->placeholder('7,1'),
                ]),
                Grid::make(2)->schema([
                    Toggle::make('templates.license_expiring.sms')->label('by SMS')->default(true),
                    Toggle::make('templates.license_expiring.whatsapp')->label('by WhatsApp'),
                ]),
                Fields::textarea('templates.license_expiring.text', 'License ending soon', false, 2),
            ]),
        ];
    }
}
