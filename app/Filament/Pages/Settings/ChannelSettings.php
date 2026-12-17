<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Pages\Settings\Concerns\ConfiguresEmail;
use App\Filament\Resources\SmsDevices\Widgets\SendersTable;
use App\Filament\Support\Fields;
use App\Models\AppToken;
use App\Models\Setting;
use App\Models\SmsDevice;
use App\Services\SmsGateway;
use App\Support\Settings;
use BackedEnum;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;

/**
 * Outreach → Channel Settings: one page, a tab per channel, so each channel is connected and set up in one place.
 *  - WhatsApp: the own WhatsApp numbers (QR link), limits and quiet hours.
 *  - SMS: the Android phones that send through their SIM, connected with one QR from the GeckoX app (the same QR also
 *    gives the app its orders, reports and approvals), plus limits, retries, quiet hours and the STOP words.
 *  - Email: the order and campaign sending services (own mailbox, PHP mail, API providers with failover), the senders,
 *    limits, tracking, the spam check and admin notifications.
 * Message texts are not here: they are in Outreach → Templates.
 */
class ChannelSettings extends MultiGroupSettingsPage
{
    use ConfiguresEmail;

    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Channel Settings';

    protected static ?string $title = 'Channel settings';

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'outreach-settings';

    /** The phone pairing QR shown in the SMS tab after "Connect a phone". */
    public ?string $qrSvg = null;

    public ?string $code = null;

    public ?string $smsCode = null;

    public static function groups(): array
    {
        return ['sms', 'mail', 'marketing'];
    }

    public function mount(): void
    {
        parent::mount();
        $this->mountEmail();
    }

    protected function mutateBeforeSave(array $data): array
    {
        return $this->mutateEmailBeforeSave($data);
    }

    public function save(): void
    {
        $state = $this->mutateBeforeSave($this->form->getState());
        $oldTheme = (string) setting('mail.template_theme', 'light');
        $settings = app(Settings::class);
        foreach (static::groups() as $group) {
            // Keep keys this screen does not show.
            $stored = json_decode((string) Setting::where('key', $group)->value('value'), true) ?: [];
            $settings->setGroup($group, array_replace_recursive($stored, $state[$group] ?? []));
        }
        $this->afterEmailSave($oldTheme, $state);
        Notification::make()->title('Saved')->success()->send();
    }

    /** A "Send test" button inside each channel's tab: WhatsApp and SMS go through the Outbox. */
    protected function testButton(string $channel): Actions
    {
        $label = ['whatsapp' => 'Send test WhatsApp', 'sms' => 'Send test SMS'][$channel];
        $action = Action::make('test_'.$channel)->label($label)->icon('heroicon-o-paper-airplane')->color('gray')->modalHeading($label);

        return Actions::make([$action
            ->schema([TextInput::make('to')->label('Phone number')->tel()->required()->placeholder('01XXXXXXXXX')->default(fn () => auth()->user()?->phone)])
            ->action(function (array $data, SmsGateway $gateway) use ($channel) {
                $name = $channel === 'whatsapp' ? 'WhatsApp' : 'SMS';
                $m = $gateway->queue($data['to'], "Test {$name} from ".t(setting('general.site_name')).'. It works.', 'transactional', ['force' => true, 'now' => true, 'channel' => $channel, 'user' => auth()->id()]);
                if (! $m) {
                    Notification::make()->title('Not queued')->body('Check the number.')->danger()->send();

                    return;
                }
                $senders = SmsDevice::where('channel', $channel)->where('is_active', true)->exists();
                Notification::make()->title($senders ? 'Queued. It goes out within a minute; see it in Outreach → Outbox.' : "Queued, but no active {$name} sender is set up yet.")
                    ->{$senders ? 'success' : 'warning'}()->send();
            })])->key('test-'.$channel);
    }

    protected function fields(): array
    {
        return [
            Tabs::make('channels')->persistTabInQueryString('channel')->columnSpanFull()->tabs([
                Tab::make('WhatsApp')->id('whatsapp')->icon('heroicon-o-chat-bubble-left-right')->schema($this->whatsapp()),
                Tab::make('SMS')->id('sms')->icon('heroicon-o-chat-bubble-left')->schema($this->sms()),
                Tab::make('Email')->id('email')->icon('heroicon-o-envelope')->schema([...$this->emailFields(), $this->emailTestButton()]),
            ]),
        ];
    }

    /** Quiet hours for one channel: marketing on that channel waits until they end. */
    protected function quiet(string $channel, string $help): Section
    {
        [, $prefix] = SmsGateway::QUIET[$channel];
        $group = $channel === 'email' ? 'marketing' : 'sms';

        return Section::make('Quiet hours')->description($help)->schema([
            Grid::make(2)->schema([
                TimePicker::make("$group.{$prefix}from")->label('From')->seconds(false),
                TimePicker::make("$group.{$prefix}to")->label('Until')->seconds(false),
            ]),
        ]);
    }

    protected function whatsapp(): array
    {
        return [
            Toggle::make('sms.whatsapp_enabled')->label('Send WhatsApp messages')
                ->helperText('From your own WhatsApp numbers, listed below. Not used for sign-up or sign-in.'),
            Livewire::make(SendersTable::class, ['channel' => 'whatsapp'])->key('senders-whatsapp'),
            Grid::make(2)->schema([
                TextInput::make('sms.whatsapp_per_minute')->label('New number: messages per minute')->numeric()->minValue(1)
                    ->helperText('WhatsApp bans numbers that send bulk messages fast. Start low.'),
                TextInput::make('sms.whatsapp_per_day')->label('New number: messages per day')->numeric()->minValue(1),
            ]),
            $this->quiet('whatsapp', 'No marketing WhatsApp messages between these times (your time zone). Service notices still go. Clear both for no quiet hours.'),
            Text::make('The STOP list and retries are shared with SMS (SMS tab). Message texts are in Outreach → Templates (WhatsApp tab).'),
            $this->testButton('whatsapp'),
        ];
    }

    protected function sms(): array
    {
        return [
            Toggle::make('sms.enabled')->label('Send SMS')
                ->helperText('From your own Android phones (GeckoX app), through their SIM. Not used for sign-up or sign-in.'),
            Section::make('Connect a phone')
                ->description('Open the GeckoX app → Add website → scan the QR. The phone then sends this site\'s SMS through its SIM, and the app shows orders, customers and reports and can approve orders.')
                ->schema([
                    View::make('filament.channel-settings-phones')->viewData(fn () => [
                        'phones' => AppToken::with('user:id,name')->whereNotNull('token_hash')->latest('last_used_at')->get(),
                        'server' => url('/'), 'minutes' => (int) setting('sms.pairing_minutes', 15),
                        'qrSvg' => $this->qrSvg, 'code' => $this->code, 'smsCode' => $this->smsCode,
                    ]),
                    $this->connectButton(),
                ]),
            Livewire::make(SendersTable::class, ['channel' => 'sms'])->key('senders-sms'),
            Section::make('Phones')->schema([
                Grid::make(3)->schema([
                    TextInput::make('sms.default_per_minute')->label('New phone: SMS per minute')->numeric()->minValue(1)
                        ->helperText('Operators block SIMs that send too fast. 4–8 per minute is safe for most BD SIMs.'),
                    TextInput::make('sms.default_per_day')->label('New phone: SMS per day')->numeric()->minValue(1),
                    TextInput::make('sms.pairing_minutes')->label('Pairing code valid for (min)')->numeric()->minValue(1),
                ]),
                Grid::make(4)->schema([
                    TextInput::make('sms.poll_seconds')->label('Phone checks for new SMS every (seconds)')->numeric()->minValue(5)->maxValue(300),
                    TextInput::make('sms.claim_batch')->label('SMS per check')->numeric()->minValue(1)->maxValue(50),
                    TextInput::make('sms.send_gap_ms')->label('Gap between two SMS (ms)')->numeric()->minValue(500),
                    TextInput::make('sms.heartbeat_seconds')->label('Status update every (seconds)')->numeric()->minValue(30),
                ]),
            ]),
            Section::make('Retries')->description('Also used for WhatsApp.')->schema([
                Grid::make(3)->schema([
                    TextInput::make('sms.claim_timeout_minutes')->label('Re-queue if no report after (min)')->numeric()->minValue(1),
                    TextInput::make('sms.max_attempts')->label('Tries per message')->numeric()->minValue(1)->maxValue(10),
                    TextInput::make('sms.ttl_hours')->label('Give up after (hours)')->numeric()->minValue(1),
                ]),
            ]),
            $this->quiet('sms', 'No marketing SMS between these times (your time zone). Service notices still go. Clear both for no quiet hours.'),
            Section::make('Marketing messages')->description('Also used for WhatsApp. Only to people who did not reply STOP.')->schema([
                Grid::make(2)->schema([
                    TextInput::make('sms.stop_keywords')->label('Opt-out words (comma separated)'),
                    TextInput::make('sms.start_keywords')->label('Opt-in again words'),
                ]),
                Fields::text('sms.marketing_footer', 'Line added under every marketing text (optional)', false,
                    'Leave empty to keep each SMS to the template alone. A footer adds length: a 70-character Bangla SMS becomes two.'),
            ]),
            Text::make('Message texts are in Outreach → Templates (SMS tab).'),
            $this->testButton('sms'),
        ];
    }

    /** "Connect a phone": a one-time QR for the GeckoX app, optionally making the phone an SMS sender (its SIM). */
    protected function connectButton(): Actions
    {
        return Actions::make([
            Action::make('connect')->label('Connect a phone')->icon('heroicon-o-qr-code')
                ->modalHeading('Connect the GeckoX app')->modalWidth('md')->modalSubmitActionLabel('Show QR code')
                ->schema([
                    Toggle::make('sms')->label('Also send SMS from this phone (its SIM)')->default(true)->live()
                        ->helperText('Adds the phone to the SMS senders below.'),
                    TextInput::make('sms_name')->label('SMS sender name')->default('Mobile phone')->maxLength(80)
                        ->visible(fn (Get $get) => (bool) $get('sms'))->required(fn (Get $get) => (bool) $get('sms')),
                ])
                ->action(fn (array $data) => $this->connect((bool) ($data['sms'] ?? false), $data['sms_name'] ?? null)),
        ])->key('connect-phone');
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
}
