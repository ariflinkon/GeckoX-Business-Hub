<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\SmsDevices\Widgets\SendersTable;
use App\Filament\Support\Fields;
use App\Models\SmsDevice;
use App\Services\Marketing\Sender;
use App\Services\SmsGateway;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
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
use Illuminate\Support\Facades\Crypt;

/**
 * Outreach → Settings: one page with a tab per channel (WhatsApp, SMS, e-mail), each with its senders (WhatsApp numbers,
 * SMS phones) listed and managed in the tab. The values stay in their own
 * settings groups: "sms" for SMS and WhatsApp, "marketing" for e-mail.
 */
class SmsSettings extends MultiGroupSettingsPage
{
    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Settings';

    protected static ?string $title = 'Outreach settings';

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'outreach-settings';

    public static function groups(): array
    {
        return ['sms', 'marketing'];
    }

    /** A "Send test" button inside each channel's tab: WhatsApp and SMS go through the Outbox, e-mail straight away. */
    protected function testButton(string $channel): Actions
    {
        $label = ['whatsapp' => 'Send test WhatsApp', 'sms' => 'Send test SMS', 'email' => 'Send test e-mail'][$channel];
        $action = Action::make('test_'.$channel)->label($label)->icon('heroicon-o-paper-airplane')->color('gray')->modalHeading($label);

        if ($channel === 'email') {
            return Actions::make([$action
                ->schema([TextInput::make('to')->label('Send to')->email()->required()->default(fn () => auth()->user()?->email)])
                ->action(function (array $data, Sender $sender) {
                    $provider = $sender->available() ?? (string) setting('marketing.provider', 'smtp');
                    $name = Sender::PROVIDERS[$provider] ?? $provider;
                    $r = $sender->send($provider, $data['to'], null, 'Test from '.t(setting('general.site_name')), '<p>This marketing e-mail went out through <b>'.e($name).'</b>.</p>', 'This marketing e-mail went out through '.$name.'.');
                    $r['ok'] ? Notification::make()->title('Sent through '.$name)->success()->send()
                        : Notification::make()->title('Not sent')->body($r['error'])->danger()->send();
                })])->key('test-email');
        }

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
                Tab::make('E-mail')->id('email')->icon('heroicon-o-envelope')->schema($this->email()),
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
            Text::make('The STOP list and retries are shared with SMS (SMS tab). Message texts are in Outreach → Templates.'),
            $this->testButton('whatsapp'),
        ];
    }

    protected function sms(): array
    {
        return [
            Toggle::make('sms.enabled')->label('Send SMS')
                ->helperText('From your own Android phones (GeckoX SMS app), listed below. Not used for sign-up or sign-in.'),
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
                Fields::text('sms.marketing_footer', 'Added under every marketing SMS'),
            ]),
            $this->testButton('sms'),
        ];
    }

    protected function email(): array
    {
        $key = function (string $p, string $label, string $help) {
            $saved = (bool) setting("marketing.{$p}_key_enc");

            return TextInput::make("marketing.{$p}_key")->label($label)->password()->revealable()->helperText($help)
                ->dehydrated(fn ($state) => filled($state))->placeholder($saved ? 'Saved — leave empty to keep' : 'Paste the API key');
        };
        $limits = fn (string $p) => Grid::make(2)->schema([
            TextInput::make("marketing.{$p}_per_minute")->label('Per minute (0 = no limit)')->numeric()->minValue(0),
            TextInput::make("marketing.{$p}_per_day")->label('Per day (0 = no limit)')->numeric()->minValue(0),
        ]);

        return [
            Section::make('Sending')->description('Campaigns and automations go out a few every minute, never above the limits below. When the main service reaches its limit, the fallback takes over; otherwise the rest waits for the next minute or day. Order and license e-mails do not count here.')->schema([
                Grid::make(2)->schema([
                    Select::make('marketing.provider')->label('Main service')->options(Sender::PROVIDERS)->required(),
                    Select::make('marketing.fallback')->label('Fallback service')->options(Sender::PROVIDERS)->placeholder('None'),
                ]),
                Grid::make(3)->schema([
                    TextInput::make('marketing.from_email')->label('From address')->email()->placeholder(config('mail.from.address'))
                        ->helperText('Must be your domain, verified in Brevo / SendLayer.'),
                    TextInput::make('marketing.reply_to')->label('Replies go to')->email(),
                    Toggle::make('marketing.checkout_opt_in')->label('Show "send me offers" on the order form')->inline(false),
                ]),
                Fields::text('marketing.from_name', 'From name'),
                Grid::make(2)->schema([
                    Toggle::make('marketing.track_opens')->label('Count opens'),
                    Toggle::make('marketing.track_clicks')->label('Count link clicks'),
                ]),
            ]),
            $this->quiet('email', 'No campaign or automation e-mails between these times (your time zone). Order and license e-mails always go. Leave empty to send any time.'),
            Section::make('Site mail server')->description('Your own mailbox, set in Settings → E-mail (with the spam check). Hostinger allows 1,000 to 3,000 e-mails a day per mailbox. Keep the daily limit well below that, so order e-mails always get through.')->schema([$limits('smtp')]),
            Section::make('Brevo')->collapsed(! setting('marketing.brevo_key_enc'))->schema([
                $key('brevo', 'API key', 'Brevo → SMTP & API → API keys. Free plan: 300 e-mails a day.'),
                $limits('brevo'),
            ]),
            Section::make('SendLayer')->collapsed(! setting('marketing.sendlayer_key_enc'))->schema([
                $key('sendlayer', 'API key', 'SendLayer → Settings → API keys.'),
                $limits('sendlayer'),
            ]),
            $this->testButton('email'),
        ];
    }

    protected function mutateBeforeSave(array $data): array
    {
        foreach (['brevo', 'sendlayer'] as $p) {
            if (filled($data['marketing']["{$p}_key"] ?? null)) {
                $data['marketing']["{$p}_key_enc"] = Crypt::encryptString(trim((string) $data['marketing']["{$p}_key"]));
            }
            unset($data['marketing']["{$p}_key"]);
        }

        return $data;
    }
}
