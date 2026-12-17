<?php

namespace App\Filament\Pages\Settings;

use App\Filament\Support\Fields;
use App\Mail\AdminNotification;
use App\Mail\Transports\ProviderChainTransport;
use App\Models\EmailTemplate;
use App\Models\Setting;
use App\Services\Mail\EmailDesign;
use App\Services\Mail\EmailProviders;
use App\Services\Mail\MailSetup;
use App\Services\Marketing\Sender;
use App\Support\Settings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Outreach → Settings → Email: everything about sending e-mail in one place.
 *  - which service sends order / account e-mail: own mailbox (SMTP), PHP mail(), or five API providers (Brevo,
 *    Sender.net, Mailjet, Mailtrap, Resend) in priority order, each with daily, monthly and unique-contact limits and
 *    automatic failover (ported from the Shebafile store);
 *  - which service sends campaigns and automations, with its own limits, tracking and quiet hours;
 *  - account e-mails (welcome, e-mail verification), the look of the built-in templates, the DNS spam check and
 *    admin notifications.
 * Values live in the "mail" and "marketing" settings groups; passwords and API keys are saved encrypted.
 */
class MailSettings extends MultiGroupSettingsPage
{
    protected static ?string $navigationParentItem = 'Settings';

    protected static string|\UnitEnum|null $navigationGroup = 'Outreach';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationLabel = 'E-mail';

    protected static ?string $title = 'E-mail';

    protected static ?int $navigationSort = 61;

    public static function groups(): array
    {
        return ['mail', 'marketing'];
    }

    public static function driverOptions(): array
    {
        return [
            'smtp' => 'My own mailbox (SMTP)',
            'php' => 'PHP mail() on the website server (like WordPress)',
            'providers' => 'E-mail API providers with automatic failover (Brevo, Sender.net, Mailjet, Mailtrap, Resend)',
            'env' => 'Hosting default (.env file)',
        ];
    }

    public static function driverDescriptions(): array
    {
        return [
            'smtp' => 'Recommended. Sends through your own mailbox (e.g. hello@geckox.net on Hostinger), signed with your domain\'s DKIM. Best inbox rate, no extra cost.',
            'php' => 'The hosting sends it directly. No password needed, but more often lands in spam: use only with SPF, DKIM and DMARC set.',
            'providers' => 'Uses the first provider in your order that is under its daily, monthly and contact limits. When one reaches a limit or answers with a quota error (HTTP 402 / 429), e-mail goes through the next one. Verify your domain in each provider first.',
            'env' => 'Uses MAIL_* from the .env file (developer setting).',
        ];
    }

    public function mount(): void
    {
        parent::mount();
        $this->data['mail']['driver'] = MailSetup::driver();
        foreach (EmailProviders::all() as $key => $p) {
            $this->data['mail']['providers'][$key] = ['enabled' => $p['enabled'], 'priority' => $p['priority'], 'daily_limit' => $p['daily'], 'monthly_limit' => $p['monthly'], 'contact_limit' => $p['contacts']];
        }
        foreach (['provider', 'fallback'] as $k) {
            $v = MailSetup::normalize($this->data['marketing'][$k] ?? null);
            $this->data['marketing'][$k] = $v === 'same' ? ($k === 'provider' ? 'smtp' : null) : $v;
        }
    }

    protected function fields(): array
    {
        $uses = fn (string $driver) => fn (Get $get) => $get('mail.driver') === $driver
            || in_array($driver === 'smtp' ? 'mailbox' : $driver, [$get('marketing.provider'), $get('marketing.fallback')], true);
        $smtpSaved = (bool) setting('mail.smtp_password_enc');

        return [
            Section::make('Sending service')->schema([
                Radio::make('mail.driver')->label('Order, account and license e-mail goes through')->live()->required()
                    ->options(static::driverOptions())->descriptions(static::driverDescriptions()),
                Grid::make(2)->schema([
                    Select::make('marketing.provider')->label('Campaigns and automations go through')->options(Sender::CHOICES)->required()->live()->native(false)
                        ->helperText('Tip: keep order e-mail on your own mailbox and send campaigns through the API providers, so a campaign never blocks order e-mail.'),
                    Select::make('marketing.fallback')->label('When that is at its limit, use')->options(Sender::CHOICES)->placeholder('Nothing: wait for the next minute or day')->live()->native(false),
                ]),
            ]),

            Section::make('Your mailbox (SMTP)')->visible($uses('smtp'))
                ->description('Hostinger: hPanel → Emails → create hello@geckox.net, then smtp.hostinger.com, port 465, SSL and that mailbox\'s password.')
                ->schema([
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextInput::make('mail.smtp_host')->label('SMTP server')->placeholder(MailSetup::HOSTINGER['host'])->helperText('Hostinger: smtp.hostinger.com'),
                        Select::make('mail.smtp_encryption')->label('Security')->options(MailSetup::ENCRYPTIONS)->default('ssl')->native(false)->selectablePlaceholder(false),
                        TextInput::make('mail.smtp_port')->label('Port')->numeric()->placeholder('465')->helperText('465 for SSL, 587 for STARTTLS'),
                        TextInput::make('mail.smtp_username')->label('Mailbox (login)')->email()->placeholder('hello@geckox.net'),
                        TextInput::make('mail.smtp_password')->label('Mailbox password')->password()->revealable()
                            ->dehydrated(fn ($state) => filled($state))->placeholder($smtpSaved ? 'Saved — leave empty to keep' : 'The mailbox password'),
                    ]),
                ]),

            Section::make('E-mail API providers')->visible($uses('providers'))
                ->description('Choose the order (Primary, Secondary, 3rd …) and the limits of each plan. Counts reset daily and monthly; unique contacts count every different recipient a provider has sent to (kept as a SHA-256 hash). 0 = no limit.')
                ->schema([
                    View::make('filament.mail-provider-usage')->viewData(fn () => ['providers' => static::usageRows()]),
                    ...collect(EmailProviders::PROVIDERS)->map(fn (array $def, string $key) => Section::make($def['label'])->compact()->collapsible()
                        ->collapsed(fn () => ! (EmailProviders::all()[$key]['configured'] ?? false))
                        ->columns(['default' => 2, 'lg' => 4])
                        ->schema([
                            Toggle::make("mail.providers.$key.enabled")->label('Use this provider')->inline(false),
                            Select::make("mail.providers.$key.priority")->label('Priority')->native(false)->selectablePlaceholder(false)
                                ->options(EmailProviders::SLOTS),
                            ...collect($def['secrets'])->map(fn (string $secret) => TextInput::make("mail.$secret")
                                ->label(str_ends_with($secret, '_secret') ? 'Secret key' : 'API key')->password()->revealable()
                                ->dehydrated(fn ($state) => filled($state))
                                ->placeholder(EmailProviders::secret($secret) !== '' ? 'Saved — leave empty to keep' : 'Paste the key')
                                ->helperText(static::providerHint($key)))->all(),
                            TextInput::make("mail.providers.$key.daily_limit")->label('Daily send limit')->numeric()->minValue(0)->placeholder((string) $def['daily']),
                            TextInput::make("mail.providers.$key.monthly_limit")->label('Monthly send limit')->numeric()->minValue(0)->placeholder((string) $def['monthly']),
                            TextInput::make("mail.providers.$key.contact_limit")->label('Unique contact limit')->numeric()->minValue(0)->placeholder((string) $def['contacts']),
                        ]))->values()->all(),
                ]),

            Section::make('Sender')->schema([
                Grid::make(3)->schema([
                    TextInput::make('mail.from_address')->label('From address')->email()->placeholder('Same as the mailbox')
                        ->helperText('Must be on your own domain (verified in each API provider). With SMTP: the mailbox itself or an alias.'),
                    TextInput::make('mail.from_name')->label('From name')->placeholder((string) config('app.name')),
                    TextInput::make('mail.reply_to')->label('Replies go to')->email()->helperText('Optional.'),
                ]),
            ]),

            Section::make('Campaigns and automations')->collapsible()->schema([
                Grid::make(3)->schema([
                    TextInput::make('marketing.from_email')->label('From address (campaigns)')->email()->placeholder('Same as order e-mail'),
                    TextInput::make('marketing.reply_to')->label('Replies go to')->email(),
                    Toggle::make('marketing.checkout_opt_in')->label('Show "send me offers" on the order form')->inline(false),
                ]),
                Fields::text('marketing.from_name', 'From name (campaigns)'),
                Grid::make(4)->schema([
                    Toggle::make('marketing.track_opens')->label('Count opens')->inline(false),
                    Toggle::make('marketing.track_clicks')->label('Count link clicks')->inline(false),
                    TextInput::make('marketing.smtp_per_minute')->label('Website server: per minute')->numeric()->minValue(0)
                        ->helperText('Own mailbox / PHP mail. 0 = no limit.'),
                    TextInput::make('marketing.smtp_per_day')->label('Website server: per day')->numeric()->minValue(0)
                        ->helperText('Hostinger allows 1,000–3,000 a day per mailbox: leave room for orders.'),
                ]),
                Grid::make(2)->schema([
                    TimePicker::make('marketing.quiet_from')->label('Quiet hours: from')->seconds(false),
                    TimePicker::make('marketing.quiet_to')->label('until')->seconds(false)
                        ->helperText('No campaign or automation e-mails between these times. Order e-mails always go. Empty = any time.'),
                ]),
            ]),

            Section::make('Account e-mails and design')->schema([
                Grid::make(3)->schema([
                    Toggle::make('mail.welcome_email')->label('Welcome e-mail right after sign-up')->inline(false),
                    Toggle::make('mail.require_verification')->label('Require e-mail verification on registration')->inline(false)
                        ->helperText('On: new accounts get a confirmation link at once and must click it before using their account. Off: accounts work straight away. Accounts made before switching it on are not asked.'),
                    ToggleButtons::make('mail.template_theme')->label('Built-in templates')->options(EmailDesign::THEMES)->inline()
                        ->icons(['light' => 'heroicon-o-sun', 'dark' => 'heroicon-o-moon'])
                        ->helperText('Light or dark version for e-mails you have not designed yourself.'),
                ]),
                Text::make('Edit, preview, test, import or export every e-mail (light and dark designs) in Outreach → Email templates.'),
            ]),

            Section::make('Spam check')
                ->description('Inboxes check these DNS records before they trust your e-mails. Add any record marked missing in hPanel → Domains → DNS / Nameservers, then press "Check again". DNS changes can take up to a few hours.')
                ->schema([
                    View::make('filament.mail-deliverability')->viewData(fn () => ['rows' => app(MailSetup::class)->check(), 'domain' => MailSetup::domain()]),
                    Grid::make(2)->schema([
                        TextInput::make('mail.dkim_selector')->label('DKIM selector (optional)')->placeholder('hostingermail1')
                            ->helperText('Only if your provider uses an unusual name.'),
                    ]),
                    Actions::make([
                        Action::make('recheck')->label('Check again')->icon('heroicon-o-arrow-path')->color('gray')->link()
                            ->action(fn () => app(MailSetup::class)->check(null, true)),
                    ]),
                ]),

            Section::make('Admin notifications')->schema([
                TextInput::make('mail.admin_email')->label('Send notifications to')->email(),
                Toggle::make('mail.notify_leads')->label('Email me new enquiries'),
                Toggle::make('mail.notify_orders')->label('Email me paid orders and manual payments'),
            ]),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function usageRows(): array
    {
        return collect(EmailProviders::all())->map(fn (array $p) => $p + ['usage' => EmailProviders::usage($p['key']), 'status' => EmailProviders::status($p)])->values()->all();
    }

    protected static function providerHint(string $key): string
    {
        return match ($key) {
            'brevo' => 'Brevo → SMTP & API → API keys (v3). Free: 300 a day.',
            'sender' => 'Sender.net → Settings → API access tokens.',
            'mailjet' => 'Mailjet → Account settings → API key management (key and secret).',
            'mailtrap' => 'Mailtrap → Sending Domains → Integration → API token.',
            'resend' => 'Resend → API Keys. The From domain must be verified in Resend.',
            default => '',
        };
    }

    protected function mutateBeforeSave(array $data): array
    {
        $mail = $data['mail'] ?? [];
        if (filled($mail['smtp_password'] ?? null)) {
            $mail['smtp_password_enc'] = Crypt::encryptString((string) $mail['smtp_password']);
        }
        unset($mail['smtp_password']);
        foreach (EmailProviders::PROVIDERS as $def) {
            foreach ($def['secrets'] as $secret) {
                if (filled($mail[$secret] ?? null)) {
                    $mail[$secret.'_enc'] = Crypt::encryptString(trim((string) $mail[$secret]));
                }
                unset($mail[$secret]);
            }
        }
        // Two providers in the same slot: keep the chosen order and number them 1 … 5 again.
        if (is_array($mail['providers'] ?? null)) {
            $keys = array_keys(EmailProviders::PROVIDERS);
            $ordered = collect($mail['providers'])->only($keys)
                ->sortBy(fn ($p, $key) => [(int) ($p['priority'] ?? 9), array_search($key, $keys)])->keys()->values();
            foreach ($ordered as $i => $key) {
                $mail['providers'][$key]['priority'] = $i + 1;
                $mail['providers'][$key]['enabled'] = (bool) ($mail['providers'][$key]['enabled'] ?? false);
                foreach (['daily_limit', 'monthly_limit', 'contact_limit'] as $limit) {
                    $value = $mail['providers'][$key][$limit] ?? null;
                    $mail['providers'][$key][$limit] = $value === null || $value === '' ? EmailProviders::PROVIDERS[$key][['daily_limit' => 'daily', 'monthly_limit' => 'monthly', 'contact_limit' => 'contacts'][$limit]] : max(0, (int) $value);
                }
            }
        }
        $mail['mailer'] = ($mail['driver'] ?? null) === 'smtp' ? 'smtp' : 'env'; // the old switch, kept in step
        // Verification applies to accounts created from the moment it is switched on.
        $wasOn = (bool) setting('mail.require_verification');
        if (! empty($mail['require_verification']) && (! $wasOn || ! setting('mail.require_verification_since'))) {
            $mail['require_verification_since'] = now()->toIso8601String();
        }
        $data['mail'] = $mail;

        return $data;
    }

    public function save(): void
    {
        $state = $this->mutateBeforeSave($this->form->getState());
        $settings = app(Settings::class);
        $oldTheme = (string) setting('mail.template_theme', 'light');
        foreach (static::groups() as $group) {
            $stored = json_decode((string) Setting::where('key', $group)->value('value'), true) ?: [];
            // Provider settings are replaced whole (a cleared limit must not fall back to the stored one).
            $merged = array_replace_recursive($stored, $state[$group] ?? []);
            $settings->setGroup($group, $merged);
        }
        // The site-wide version follows to every e-mail that still uses its built-in design (no own HTML).
        $theme = (string) ($state['mail']['template_theme'] ?? $oldTheme);
        if ($theme !== $oldTheme && isset(EmailDesign::THEMES[$theme])) {
            EmailTemplate::query()->get()->filter(fn (EmailTemplate $t) => blank(array_filter((array) $t->html)))
                ->each(fn (EmailTemplate $t) => $t->update(['theme' => $theme]));
            Cache::forget(EmailTemplate::CACHE_KEY);
        }
        MailSetup::refresh();
        app(MailSetup::class)->check(null, true);
        Notification::make()->title('Saved')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Send test e-mail')->icon('heroicon-o-paper-airplane')->color('gray')
                ->schema([
                    TextInput::make('to')->label('Send to')->email()->required()->default(fn () => setting('mail.admin_email') ?: auth()->user()?->email)
                        ->helperText('Tip: send to a Gmail address and check that it lands in the inbox, not spam.'),
                    Radio::make('which')->label('Through')->inline()->default('orders')
                        ->options(['orders' => 'Order e-mail service', 'marketing' => 'Campaign e-mail service']),
                ])
                ->action(function (array $data, Sender $sender) {
                    MailSetup::refresh();
                    try {
                        if (($data['which'] ?? 'orders') === 'marketing') {
                            $choice = $sender->available() ?? (string) setting('marketing.provider', 'smtp');
                            $r = $sender->send($choice, $data['to'], null, 'Test from '.t(setting('general.site_name')), '<p>This campaign e-mail went out through <b>'.e(Sender::CHOICES[$choice] ?? $choice).'</b>.</p>', 'This campaign e-mail went out.');
                            throw_unless($r['ok'], new \RuntimeException((string) $r['error']));
                            $through = Sender::PROVIDERS[$r['provider']] ?? $r['provider'];
                        } else {
                            ProviderChainTransport::$lastProvider = null;
                            $through = static::driverOptions()[MailSetup::driver()] ?? MailSetup::driver();
                            Mail::to($data['to'])->send(new AdminNotification('Test email', ['Status' => 'E-mail is working.', 'Sent through' => $through]));
                            if ($p = ProviderChainTransport::$lastProvider) {
                                $through = EmailProviders::PROVIDERS[$p]['label'] ?? $p;
                            }
                        }
                        Notification::make()->title('Sent to '.$data['to'])->body('Through '.$through)->success()->send();
                    } catch (Throwable $e) {
                        Notification::make()->title('E-mail failed')->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
                    }
                }),
        ];
    }
}
