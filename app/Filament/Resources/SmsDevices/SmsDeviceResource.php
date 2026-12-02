<?php

namespace App\Filament\Resources\SmsDevices;

use App\Models\SmsDevice;
use App\Services\SmsGateway;
use App\Services\WhatsappRunner;
use BackedEnum;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use UnitEnum;

class SmsDeviceResource extends Resource
{
    protected static ?string $model = SmsDevice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static string|UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?int $navigationSort = 21;

    protected static ?string $navigationParentItem = 'SMS & WhatsApp';

    protected static ?string $modelLabel = 'SMS phone';

    protected static ?string $navigationLabel = 'SMS phones';

    protected static ?string $slug = 'sms-devices';

    /** Which messages this list is for. WhatsApp servers use the same table and API (WhatsappDeviceResource). */
    protected static string $channel = 'sms';

    public static function channel(): string
    {
        return static::$channel;
    }

    public static function isWhatsapp(): bool
    {
        return static::$channel === 'whatsapp';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('channel', static::$channel);
    }

    public static function form(Schema $schema): Schema
    {
        $wa = static::isWhatsapp();

        return $schema->components([
            Hidden::make('channel')->default(static::$channel),
            Toggle::make('runs_here')->label('Run it on this website\'s hosting (built in)')->default(true)->visible($wa)
                ->helperText('Recommended. The website runs its own WhatsApp server and keeps it running with the per-minute cron. Then press "Link WhatsApp" and scan the QR with your phone. Switch off only if you run your own server through the API.'),
            Grid::make(2)->schema([
                TextInput::make('name')->required()->placeholder($wa ? 'Office WhatsApp server' : 'Office phone · GP SIM'),
                TextInput::make('phone_number')->label($wa ? 'WhatsApp number it sends from (info)' : 'SIM number (info)'),
            ]),
            Grid::make(4)->schema([
                TextInput::make('per_minute')->label('Messages per minute')->numeric()->minValue(1)->required()
                    ->default(fn () => (int) setting($wa ? 'sms.whatsapp_per_minute' : 'sms.default_per_minute', $wa ? 3 : 6)),
                TextInput::make('per_day')->label('Messages per day')->numeric()->minValue(1)->required()
                    ->default(fn () => (int) setting($wa ? 'sms.whatsapp_per_day' : 'sms.default_per_day', $wa ? 100 : 200)),
                Toggle::make('allow_marketing')->label('Also send marketing')->default(true)->inline(false),
                Toggle::make('is_active')->label('Active')->default(true)->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->description(fn (SmsDevice $d) => trim(($d->operator ?: '').' '.($d->phone_number ?: '')) ?: null)->searchable(),
                TextColumn::make('whatsapp')->label('WhatsApp')->badge()->visible(static::isWhatsapp())
                    ->state(fn (SmsDevice $d) => SmsDevice::LINK_STATES[$d->linkState()] ?? 'Not linked')
                    ->color(fn (SmsDevice $d) => match ($d->linkState()) {
                        'connected' => 'success', 'qr', 'code', 'starting' => 'warning', 'error', 'no_node', 'stopped' => 'danger', default => 'gray'
                    })
                    ->description(fn (SmsDevice $d) => $d->linkState() === 'connected' ? $d->phone_number : ($d->link_error ?: null)),
                TextColumn::make('online')->label('Status')->badge()->visible(! static::isWhatsapp())
                    ->state(fn (SmsDevice $d) => ! $d->isPaired() ? 'Not paired' : (! $d->is_active ? 'Off' : ($d->isOnline() ? 'Online' : 'Offline')))
                    ->color(fn (string $state) => match ($state) {
                        'Online' => 'success', 'Offline' => 'danger', default => 'gray'
                    })
                    ->description(fn (SmsDevice $d) => $d->last_seen_at ? 'seen '.$d->last_seen_at->diffForHumans() : null),
                TextColumn::make('battery')->visible(! static::isWhatsapp())->formatStateUsing(fn (SmsDevice $d) => $d->battery !== null ? $d->battery.'%'.($d->charging ? ' ⚡' : '') : '—')
                    ->color(fn (SmsDevice $d) => $d->battery !== null && $d->battery < 20 && ! $d->charging ? 'danger' : null),
                TextColumn::make('today')->label('Sent today')->state(fn (SmsDevice $d) => $d->sentSince(now()->startOfDay()).' / '.$d->per_day),
                TextColumn::make('per_minute')->label('Per min'),
                IconColumn::make('allow_marketing')->label('Marketing')->boolean(),
                TextColumn::make('device_model')->label('Phone')->visible(! static::isWhatsapp())->description(fn (SmsDevice $d) => $d->app_version ? 'app '.$d->app_version : null)->toggleable(),
            ])
            ->recordActions([
                ...(static::isWhatsapp() ? [self::linkAction(), self::unlinkAction()] : []),
                self::pairAction()->visible(fn (SmsDevice $d) => ! $d->runs_here),
                Actions\EditAction::make(),
                Action::make('unpair')->label('Unpair')->icon('heroicon-o-link-slash')->color('danger')->requiresConfirmation()
                    ->modalDescription(static::isWhatsapp() ? 'The server stops getting WhatsApp messages at once. Pair it again to use it.' : 'The phone stops getting SMS at once. Pair it again to use it.')
                    ->visible(fn (SmsDevice $d) => $d->isPaired() && ! $d->runs_here)
                    ->action(fn (SmsDevice $d) => $d->forceFill(['token_hash' => null])->save()),
            ])
            ->toolbarActions([Actions\DeleteBulkAction::make()])
            ->emptyStateHeading(static::isWhatsapp() ? 'No WhatsApp server yet' : 'No phone yet')
            ->emptyStateDescription(static::isWhatsapp()
                ? 'Add a WhatsApp server, then press "Link WhatsApp" and scan the QR with WhatsApp on your phone.'
                : 'Add a phone, then scan its pairing QR code with the GeckoX SMS app.');
    }

    /** Shows the WhatsApp QR (or pairing code) live from the built-in server; scanning it links the number. */
    public static function linkAction(): Action
    {
        return Action::make('link')->icon('heroicon-o-qr-code')->color('success')
            ->label(fn (SmsDevice $d) => $d->linkState() === 'connected' ? 'WhatsApp status' : 'Link WhatsApp')
            ->modalHeading('Link your WhatsApp number')->modalWidth('md')
            ->modalSubmitAction(false)->modalCancelActionLabel('Close')
            ->visible(fn (SmsDevice $d) => $d->runs_here || $d->isPaired())
            ->mountUsing(function (SmsDevice $d) {
                $d->forceFill(['link_requested_at' => now()])->save();
                // Don't wait for the next cron minute when the server is not running yet.
                if ($d->runs_here && $d->is_active) {
                    rescue(function () use ($d) {
                        $runner = app(WhatsappRunner::class);
                        $runner->isRunning($d) || $runner->start($d);
                    }, report: false);
                }
            })
            ->modalContent(function (SmsDevice $d) {
                $d->refresh();
                if ($d->linkState() !== 'connected') {
                    $d->forceFill(['link_requested_at' => now()])->saveQuietly(); // keeps the server showing fresh QR codes while this is open
                }
                $svg = null;
                if ($d->linkState() === 'qr' && $d->link_qr) {
                    $svg = (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => EccLevel::L, 'addQuietzone' => true])))->render($d->link_qr);
                    $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
                }

                return view('filament.sms.whatsapp-link', ['device' => $d, 'state' => $d->linkState(), 'svg' => $svg]);
            })
            ->extraModalFooterActions(fn (SmsDevice $d) => $d->linkState() === 'connected' ? [] : [
                Action::make('useCode')->label(fn () => $d->link_phone ? 'Use a QR instead' : 'Link with phone number instead')->link()
                    ->schema(fn () => $d->link_phone ? [] : [TextInput::make('phone')->label('Your WhatsApp number')->placeholder('01711-000000')->required()->tel()])
                    ->modalHeading('Link with a code')->modalSubmitActionLabel('Get code')
                    ->modalDescription('WhatsApp shows a box for an 8-character code. Type the code you see here.')
                    ->requiresConfirmation(fn () => (bool) $d->link_phone)
                    ->action(function (array $data) use ($d) {
                        $phone = $d->link_phone ? null : SmsGateway::normalize($data['phone'] ?? '');
                        $d->forceFill(['link_phone' => $phone, 'link_requested_at' => now(), 'link_command' => 'restart'])->save();
                    }),
            ]);
    }

    public static function unlinkAction(): Action
    {
        return Action::make('unlink')->label('Unlink WhatsApp')->icon('heroicon-o-link-slash')->color('danger')->requiresConfirmation()
            ->modalDescription('The server logs out of your WhatsApp number and stops sending. You can link it again any time.')
            ->visible(fn (SmsDevice $d) => $d->linkState() === 'connected')
            ->action(fn (SmsDevice $d) => $d->forceFill(['link_command' => 'logout'])->save());
    }

    public static function pairAction(): Action
    {
        return Action::make('pair')->label(fn (SmsDevice $d) => $d->isPaired() ? 'Pair again' : 'Pair')->icon('heroicon-o-qr-code')
            ->modalHeading(fn (SmsDevice $d) => $d->channel === 'whatsapp' ? 'Pair this WhatsApp server' : 'Pair this phone')
            ->modalSubmitAction(false)->modalCancelActionLabel('Done')
            ->modalContent(function (SmsDevice $d) {
                // The modal can re-render; keep showing the same code until it expires.
                $key = 'sms-pair:'.$d->id;
                $code = $d->pairing_expires_at?->isFuture() ? Cache::get($key) : null;
                if (! $code) {
                    $code = $d->startPairing();
                    Cache::put($key, $code, $d->pairing_expires_at);
                }
                $payload = json_encode(['type' => $d->channel === 'whatsapp' ? 'geckox-whatsapp' : 'geckox-sms', 'v' => 1, 'server' => url('/'), 'code' => $code], JSON_UNESCAPED_SLASHES);
                $svg = (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => EccLevel::M, 'addQuietzone' => true])))->render($payload);
                $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);

                return view('filament.sms.pair', ['device' => $d, 'code' => $code, 'svg' => $svg, 'server' => url('/'), 'minutes' => (int) setting('sms.pairing_minutes', 15)]);
            });
    }

    public static function addLabel(): string
    {
        return static::isWhatsapp() ? 'Add WhatsApp server' : 'Add phone';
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
