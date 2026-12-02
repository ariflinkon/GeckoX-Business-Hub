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
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Outreach settings: SMS & WhatsApp';

    protected static ?int $navigationSort = 60;

    public static function group(): string
    {
        return 'sms';
    }

    protected function fields(): array
    {
        return [
            Section::make('SMS & WhatsApp')->description('SMS go out from your own Android phones (GeckoX SMS app) and WhatsApp messages from your own WhatsApp number: both are added in Outreach Hub → SMS & WhatsApp senders. The automatic message texts are in Outreach Hub → Templates. Neither is used for sign-up or sign-in.')->schema([
                Grid::make(2)->schema([
                    Toggle::make('enabled')->label('Send SMS'),
                    Toggle::make('whatsapp_enabled')->label('Send WhatsApp messages')
                        ->helperText('From your own WhatsApp number (Outreach Hub → SMS & WhatsApp senders). Same limits, quiet hours and STOP list as SMS.'),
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
        ];
    }
}
