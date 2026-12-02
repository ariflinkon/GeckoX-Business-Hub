<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Services\Marketing\Sender;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\Crypt;

class MarketingSettings extends SettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach Hub';

    protected static ?string $navigationParentItem = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'E-mail sending';

    protected static ?string $title = 'Marketing e-mail';

    protected static ?int $navigationSort = 9;

    public static function group(): string
    {
        return 'marketing';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Send test e-mail')->icon('heroicon-o-paper-airplane')->color('gray')
                ->schema([TextInput::make('to')->email()->required()->default(fn () => auth()->user()?->email)])
                ->action(function (array $data, Sender $sender) {
                    $provider = $sender->available() ?? (string) setting('marketing.provider', 'smtp');
                    $r = $sender->send($provider, $data['to'], null, 'Test from '.t(setting('general.site_name')), '<p>This marketing e-mail went out through <b>'.e(Sender::PROVIDERS[$provider] ?? $provider).'</b>.</p>', 'This marketing e-mail went out through '.$provider.'.');
                    $r['ok'] ? Notification::make()->title('Sent through '.(Sender::PROVIDERS[$provider] ?? $provider))->success()->send()
                        : Notification::make()->title('Not sent')->body($r['error'])->danger()->send();
                }),
        ];
    }

    protected function fields(): array
    {
        $key = function (string $p, string $label, string $help) {
            $saved = (bool) setting("marketing.{$p}_key_enc");

            return TextInput::make("{$p}_key")->label($label)->password()->revealable()->helperText($help)
                ->dehydrated(fn ($state) => filled($state))->placeholder($saved ? 'Saved — leave empty to keep' : 'Paste the API key');
        };
        $limits = fn (string $p) => Grid::make(2)->schema([
            TextInput::make("{$p}_per_minute")->label('Per minute (0 = no limit)')->numeric()->minValue(0),
            TextInput::make("{$p}_per_day")->label('Per day (0 = no limit)')->numeric()->minValue(0),
        ]);

        return [
            Section::make('Sending')->description('Campaigns and automations go out a few every minute, never above the limits below. When the main service reaches its limit, the fallback takes over; otherwise the rest waits for the next minute or day. Order and licence e-mails do not count here.')->schema([
                Grid::make(2)->schema([
                    Select::make('provider')->label('Main service')->options(Sender::PROVIDERS)->required(),
                    Select::make('fallback')->label('Fallback service')->options(Sender::PROVIDERS)->placeholder('None'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('from_email')->label('From address')->email()->placeholder(config('mail.from.address'))
                        ->helperText('Must be your domain, verified in Brevo / SendLayer.'),
                    TextInput::make('reply_to')->label('Replies go to')->email(),
                    Toggle::make('checkout_opt_in')->label('Show "send me offers" on the order form')->inline(false),
                ]),
                Fields::text('from_name', 'From name'),
                Grid::make(2)->schema([
                    Toggle::make('track_opens')->label('Count opens'),
                    Toggle::make('track_clicks')->label('Count link clicks'),
                ]),
            ]),
            Section::make('Own mailbox (SMTP in .env)')->description('Hostinger allows 1,000 to 3,000 e-mails a day per mailbox. Keep the daily limit well below that, so order e-mails always get through.')->schema([$limits('smtp')]),
            Section::make('Brevo')->collapsed(! setting('marketing.brevo_key_enc'))->schema([
                $key('brevo', 'API key', 'Brevo → SMTP & API → API keys. Free plan: 300 e-mails a day.'),
                $limits('brevo'),
            ]),
            Section::make('SendLayer')->collapsed(! setting('marketing.sendlayer_key_enc'))->schema([
                $key('sendlayer', 'API key', 'SendLayer → Settings → API keys.'),
                $limits('sendlayer'),
            ]),
        ];
    }

    protected function mutateBeforeSave(array $data): array
    {
        foreach (['brevo', 'sendlayer'] as $p) {
            if (filled($data["{$p}_key"] ?? null)) {
                $data["{$p}_key_enc"] = Crypt::encryptString(trim((string) $data["{$p}_key"]));
            }
            unset($data["{$p}_key"]);
        }

        return $data;
    }
}
