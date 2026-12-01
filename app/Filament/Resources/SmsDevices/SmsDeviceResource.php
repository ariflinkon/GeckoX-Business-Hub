<?php

namespace App\Filament\Resources\SmsDevices;

use App\Models\SmsDevice;
use BackedEnum;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SmsDeviceResource extends Resource
{
    protected static ?string $model = SmsDevice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'SMS phone';

    protected static ?string $navigationLabel = 'SMS phones & WhatsApp';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->schema([
                TextInput::make('name')->required()->placeholder('Office phone · GP SIM'),
                \Filament\Forms\Components\Select::make('channel')->label('Sends')->options(['sms' => 'SMS (Android phone with a SIM)', 'whatsapp' => 'WhatsApp (your own WhatsApp server)'])
                    ->default('sms')->required()->live()
                    ->afterStateUpdated(function ($state, $set) {
                        $wa = $state === 'whatsapp';
                        $set('per_minute', (int) setting($wa ? 'sms.whatsapp_per_minute' : 'sms.default_per_minute', $wa ? 3 : 6));
                        $set('per_day', (int) setting($wa ? 'sms.whatsapp_per_day' : 'sms.default_per_day', $wa ? 100 : 200));
                    })
                    ->helperText('A WhatsApp server pairs with the same code and API as a phone and only takes WhatsApp messages.'),
                TextInput::make('phone_number')->label('Number (info)'),
            ]),
            Grid::make(4)->schema([
                TextInput::make('per_minute')->label('Messages per minute')->numeric()->minValue(1)->default(fn () => (int) setting('sms.default_per_minute', 6))->required(),
                TextInput::make('per_day')->label('Messages per day')->numeric()->minValue(1)->default(fn () => (int) setting('sms.default_per_day', 200))->required(),
                Toggle::make('allow_marketing')->label('Also send marketing')->default(true)->inline(false),
                Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('channel')->label('Sends')->badge()->formatStateUsing(fn (?string $state) => $state === 'whatsapp' ? 'WhatsApp' : 'SMS')->color(fn (?string $state) => $state === 'whatsapp' ? 'success' : 'gray'),
                TextColumn::make('name')->description(fn (SmsDevice $d) => trim(($d->operator ?: '').' '.($d->phone_number ?: '')) ?: null)->searchable(),
                TextColumn::make('online')->label('Status')->badge()
                    ->state(fn (SmsDevice $d) => ! $d->isPaired() ? 'Not paired' : (! $d->is_active ? 'Off' : ($d->isOnline() ? 'Online' : 'Offline')))
                    ->color(fn (string $state) => match ($state) { 'Online' => 'success', 'Offline' => 'danger', default => 'gray' })
                    ->description(fn (SmsDevice $d) => $d->last_seen_at ? 'seen '.$d->last_seen_at->diffForHumans() : null),
                TextColumn::make('battery')->formatStateUsing(fn (SmsDevice $d) => $d->battery !== null ? $d->battery.'%'.($d->charging ? ' ⚡' : '') : '—')
                    ->color(fn (SmsDevice $d) => $d->battery !== null && $d->battery < 20 && ! $d->charging ? 'danger' : null),
                TextColumn::make('today')->label('Sent today')->state(fn (SmsDevice $d) => $d->sentSince(now()->startOfDay()).' / '.$d->per_day),
                TextColumn::make('per_minute')->label('Per min'),
                IconColumn::make('allow_marketing')->label('Marketing')->boolean(),
                TextColumn::make('device_model')->label('Phone')->description(fn (SmsDevice $d) => $d->app_version ? 'app '.$d->app_version : null)->toggleable(),
            ])
            ->recordActions([
                self::pairAction(),
                Actions\EditAction::make(),
                Action::make('unpair')->label('Unpair')->icon('heroicon-o-link-slash')->color('danger')->requiresConfirmation()
                    ->modalDescription('The phone stops getting SMS at once. Pair it again to use it.')
                    ->visible(fn (SmsDevice $d) => $d->isPaired())
                    ->action(fn (SmsDevice $d) => $d->forceFill(['token_hash' => null])->save()),
            ])
            ->toolbarActions([Actions\DeleteBulkAction::make()])
            ->emptyStateHeading('No phone yet')
            ->emptyStateDescription('Add a phone, then scan its pairing QR code with the GeckoX SMS app.');
    }

    public static function pairAction(): Action
    {
        return Action::make('pair')->label(fn (SmsDevice $d) => $d->isPaired() ? 'Pair again' : 'Pair phone')->icon('heroicon-o-qr-code')
            ->modalHeading('Pair this phone')
            ->modalSubmitAction(false)->modalCancelActionLabel('Done')
            ->modalContent(function (SmsDevice $d) {
                // The modal can re-render; keep showing the same code until it expires.
                $key = 'sms-pair:'.$d->id;
                $code = $d->pairing_expires_at?->isFuture() ? \Illuminate\Support\Facades\Cache::get($key) : null;
                if (! $code) {
                    $code = $d->startPairing();
                    \Illuminate\Support\Facades\Cache::put($key, $code, $d->pairing_expires_at);
                }
                $payload = json_encode(['type' => $d->channel === 'whatsapp' ? 'geckox-whatsapp' : 'geckox-sms', 'v' => 1, 'server' => url('/'), 'code' => $code], JSON_UNESCAPED_SLASHES);
                $svg = (new QRCode(new QROptions(['outputType' => \chillerlan\QRCode\Output\QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M, 'addQuietzone' => true])))->render($payload);
                $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);

                return view('filament.sms.pair', ['device' => $d, 'code' => $code, 'svg' => $svg, 'server' => url('/'), 'minutes' => (int) setting('sms.pairing_minutes', 15)]);
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSmsDevices::route('/'),
            'create' => Pages\CreateSmsDevice::route('/create'),
            'edit' => Pages\EditSmsDevice::route('/{record}/edit'),
        ];
    }
}
