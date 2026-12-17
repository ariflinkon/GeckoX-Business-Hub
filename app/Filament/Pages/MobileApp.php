<?php

namespace App\Filament\Pages;

use App\Models\AppToken;
use App\Models\SmsDevice;
use BackedEnum;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use UnitEnum;

/**
 * Settings → Mobile app: connect the GeckoX Android app with one QR. The app then shows orders (product and service),
 * customers, sales and campaign reports, approves pending orders and creates new ones as this admin. The same QR can also
 * make the phone an SMS sender (it sends the site's SMS through its SIM).
 */
class MobileApp extends Page
{
    protected static ?string $navigationParentItem = 'Settings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static string|UnitEnum|null $navigationGroup = 'Outreach';

    protected static ?int $navigationSort = 62;

    protected static ?string $navigationLabel = 'Mobile app';

    protected static ?string $title = 'Mobile app';

    protected static ?string $slug = 'mobile-app';

    protected string $view = 'filament.pages.mobile-app';

    public ?string $qrSvg = null;

    public ?string $code = null;

    public ?string $smsCode = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')->label('Connect a phone')->icon('heroicon-o-qr-code')
                ->modalHeading('Connect the GeckoX app')->modalWidth('md')->modalSubmitActionLabel('Show QR code')
                ->schema([
                    Toggle::make('sms')->label('Also send SMS from this phone (its SIM)')->default(true)->live()
                        ->helperText('Makes the phone an SMS sender in Outreach → Settings → SMS.'),
                    TextInput::make('sms_name')->label('SMS sender name')->default('Mobile phone')->maxLength(80)
                        ->visible(fn (Get $get) => (bool) $get('sms'))->required(fn (Get $get) => (bool) $get('sms')),
                ])
                ->action(fn (array $data) => $this->connect((bool) ($data['sms'] ?? false), $data['sms_name'] ?? null)),
        ];
    }

    public function connect(bool $sms, ?string $smsName): void
    {
        [, $this->code] = AppToken::startPairing(auth()->user());
        $this->smsCode = null;
        if ($sms) {
            $name = trim((string) $smsName) ?: 'Mobile phone';
            $device = SmsDevice::where('channel', 'sms')->where('name', $name)->whereNull('token_hash')->first()
                ?? SmsDevice::create(['name' => $name, 'channel' => 'sms',
                    'per_minute' => (int) setting('sms.default_per_minute', 6), 'per_day' => (int) setting('sms.default_per_day', 200),
                    'allow_marketing' => true, 'is_active' => true]);
            $this->smsCode = $device->startPairing();
        }
        $payload = json_encode(array_filter(['type' => 'geckox-app', 'v' => 1, 'server' => url('/'), 'code' => $this->code, 'sms_code' => $this->smsCode]), JSON_UNESCAPED_SLASHES);
        $svg = (new QRCode(new QROptions(['outputType' => QROutputInterface::MARKUP_SVG, 'outputBase64' => false, 'eccLevel' => EccLevel::M, 'addQuietzone' => true])))->render($payload);
        $this->qrSvg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    }

    public function disconnect(int $id): void
    {
        AppToken::whereKey($id)->delete();
        Notification::make()->title('Phone disconnected')->success()->send();
    }

    protected function getViewData(): array
    {
        return [
            'phones' => AppToken::with('user:id,name')->whereNotNull('token_hash')->latest('last_used_at')->get(),
            'server' => url('/'),
            'minutes' => (int) setting('sms.pairing_minutes', 15),
        ];
    }
}
