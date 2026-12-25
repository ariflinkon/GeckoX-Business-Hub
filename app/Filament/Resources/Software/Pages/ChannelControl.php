<?php

namespace App\Filament\Resources\Software\Pages;

use App\Models\License;
use App\Services\ToolAdmin;
use App\Services\ToolChannels;
use App\Services\ToolMessages;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Which ways of sending a message the customers of an online tool have, for which packages and how many a month. The tool keeps this and
 * refuses everything else itself. Automatic SMS and WhatsApp go through an account of the product, never through GeckoX's own phones or number.
 */
class ChannelControl extends ProjectPage
{
    public const NAMES = ['whatsapp' => 'Automatic WhatsApp', 'sms' => 'SMS', 'email' => 'E-mail', 'share' => 'Share on WhatsApp'];

    private const HINTS = [
        'whatsapp' => 'Sent by itself through the WhatsApp Business account below.',
        'sms' => 'Sent by itself through the SMS company below.',
        'email' => 'Sent by itself through the mail service of this website, with the name of the agency. Mails for signing in, confirming an address and resetting a password always go and are not part of this.',
        'share' => 'A button that opens the WhatsApp of the agency itself with the text ready. Nothing is sent from here and it costs nothing.',
    ];

    /** Help from a computer, for a tool that reports it under "extras". */
    private const EXTRAS = [
        'voice' => ['Booking by voice (AI)', 'Somebody at the counter says a booking and the form is filled in. The sentence goes to the AI company without telephone numbers; customer lists and pictures never do. Every sentence costs money.', 'Sentences a month'],
        'forecast' => ['Forecast of busy days', 'Reckoned in the tool from the own bookings of a customer. Nothing leaves it and it costs nothing.', null],
    ];

    protected static ?string $section = 'channels';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationLabel = 'Channel control';

    protected static ?string $title = 'Channel control';

    protected string $view = 'filament.pages.software.channels';

    /** @var array<string, mixed>|null null while the tool does not answer */
    public ?array $data = null;

    /** @var list<string> */
    public array $plans = [];

    /** @var array<string, int> agencies by package */
    public array $agencies = [];

    /** @var array<string, array{ready: bool, has_key: bool}> */
    public array $carriers = [];

    /** @var list<string> */
    public array $extras = [];

    public ?string $silent = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->show($this->here() ? $this->kept() : $this->ask('channels'));
    }

    /** Its messages leave from this website, so this website keeps and counts them (App\Services\ToolChannels). */
    private function here(): bool
    {
        return ToolChannels::keeps($this->code());
    }

    /** @return array<string, mixed> the same shape as the answer of a tool */
    private function kept(): array
    {
        return ['channels' => array_map(fn (array $one): array => $one + ['cost' => 0], ToolChannels::of($this->code())), 'plans' => ToolChannels::plans($this->code()),
            'agencies' => License::query()->where('product_code', $this->code())->whereIn('status', ['active', 'trial'])->selectRaw('plan_code, count(*) as n')->groupBy('plan_code')->pluck('n', 'plan_code')->all(), 'carriers' => []];
    }

    /** @return array<string, string> */
    private function names(): array
    {
        return $this->here() ? array_intersect_key(self::NAMES, array_flip(ToolMessages::CHANNELS)) : self::NAMES;
    }

    private function hint(string $channel): string
    {
        return $this->here() ? ($channel === 'email' ? 'Sent by the mail service of this website.' : 'Sent from the phones and numbers of this website, within the limits a day in Settings.').' The own phone of a customer always works and is not part of this.' : self::HINTS[$channel];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            ...array_map(fn (string $channel, string $name) => Section::make($name)->description($this->hint($channel))->columns(3)->schema([
                $channel === 'share' || $this->here()
                    ? Select::make("channels.$channel.mode")->label('State')->options(['off' => 'Off', 'on' => 'On'])->required()->selectablePlaceholder(false)->live()
                    : Select::make("channels.$channel.mode")->label('State')->options(['off' => 'Off', 'test' => 'Test: counted, nothing is sent', 'on' => 'On'])->required()->selectablePlaceholder(false)->live()
                        ->helperText('Off: customers see no trace of it, and the tool refuses it.'),
                ...($channel === 'share' || $this->here() ? [] : [TextInput::make("channels.$channel.cost")->label($channel === 'sms' ? 'Cost of one SMS part' : 'Cost of one message')->prefix('৳')->numeric()->minValue(0)->maxValue(1000)->step('0.01')->required()->helperText('For the estimate in the report.')]),
                Grid::make(3)->columnSpanFull()->hidden(fn (Get $get): bool => $get("channels.$channel.mode") === 'off')->schema(fn (): array => array_map(fn (string $plan) => Grid::make(1)->schema([
                    Toggle::make("channels.$channel.plans.$plan.on")->label(ucfirst($plan).' package')->helperText(fn (): string => ($n = $this->agencies[$plan] ?? 0) === 1 ? '1 agency' : "$n agencies"),
                    ...($channel === 'share' ? [] : [TextInput::make("channels.$channel.plans.$plan.quota")->label('Messages a month')->integer()->minValue(0)->maxValue(1000000)->placeholder('No limit of its own')]),
                ]), $this->plans)),
            ]), array_keys($this->names()), $this->names()),
            ...($this->here() ? [] : [Section::make('Account at the SMS company')->description('An account of this product. SMS cannot be switched on without it; Test works without.')->collapsed(fn (): bool => $this->carriers['sms']['ready'] ?? false)->columns(2)->schema([
                TextInput::make('carriers.sms.url')->label('Address of the API')->placeholder('https://')->startsWith('https://')->maxLength(300),
                Select::make('carriers.sms.method')->label('Method')->options(['POST' => 'POST', 'GET' => 'GET']),
                TextInput::make('carriers.sms.fields')->label('Fields')->placeholder('api_key={key}&senderid={sender}&number={to}&message={text}')->helperText('As in the manual of the company, with {key}, {sender}, {to} and {text} in their places.')->maxLength(1000)->columnSpanFull(),
                TextInput::make('carriers.sms.sender')->label('Sender ID')->maxLength(60),
                TextInput::make('carriers.sms.ok')->label('Words in a good answer')->helperText('Such as 202 or "success". Empty: every answer without an error counts.')->maxLength(100),
                $this->key('sms'),
            ]),
                Section::make('WhatsApp Business account')->description('An account of this product at Meta, with an approved template that has one variable in its body. Automatic WhatsApp cannot be switched on without it.')->collapsed(fn (): bool => $this->carriers['whatsapp']['ready'] ?? false)->columns(2)->schema([
                    TextInput::make('carriers.whatsapp.phone_id')->label('Phone number ID')->maxLength(60),
                    TextInput::make('carriers.whatsapp.template')->label('Name of the template')->maxLength(200),
                    TextInput::make('carriers.whatsapp.language')->label('Language of the template')->placeholder('bn')->maxLength(10),
                    $this->key('whatsapp'),
                ])]),
            ...array_map(fn (string $extra): Section => Section::make(self::EXTRAS[$extra][0])->description(self::EXTRAS[$extra][1])->columns(3)->schema([
                Select::make("extras.$extra.mode")->label('State')->options(['off' => 'Off', 'on' => 'On'])->required()->selectablePlaceholder(false)->live()->helperText('Off: customers see no trace of it, and the tool refuses it.'),
                ...($extra === 'voice' ? [$this->key('ai')->label('Key of the AI account')->columnSpan(2)] : []),
                Grid::make(3)->columnSpanFull()->hidden(fn (Get $get): bool => $get("extras.$extra.mode") === 'off')->schema(fn (): array => array_map(fn (string $plan) => Grid::make(1)->schema([
                    Toggle::make("extras.$extra.plans.$plan.on")->label(ucfirst($plan).' package')->helperText(fn (): string => ($n = $this->agencies[$plan] ?? 0) === 1 ? '1 agency' : "$n agencies"),
                    ...(self::EXTRAS[$extra][2] === null ? [] : [TextInput::make("extras.$extra.plans.$plan.quota")->label(self::EXTRAS[$extra][2])->integer()->minValue(0)->maxValue(1000000)->placeholder('No limit of its own')]),
                ]), $this->plans)),
            ]), $this->extras),
        ]);
    }

    private function key(string $channel): TextInput
    {
        return TextInput::make("carriers.$channel.key")->label($channel === 'sms' ? 'API key' : 'Access token')->password()->autocomplete('new-password')->maxLength(1000)
            ->helperText(fn (): string => ($this->carriers[$channel]['has_key'] ?? false) ? 'One is saved. Leave empty to keep it.' : 'Kept encrypted in the tool and never shown again.');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')->label('Save changes')->icon('heroicon-o-check')->visible(fn (): bool => $this->data !== null)
                // A mistake in the form shows before the reason is asked for.
                ->mountUsing(function (Schema $schema): void {
                    $this->form->validate();
                    $schema->fill();
                })
                ->schema([self::reason()])->modalWidth('md')->action(fn (array $data) => $this->save($data['reason'])),
        ];
    }

    public function save(string $reason): void
    {
        // The packages of a channel that is off are not on the page but stay as they are.
        $this->form->validate();
        $channels = [];
        foreach (array_keys($this->names()) as $channel) {
            $one = $this->data['channels'][$channel];
            $channels[$channel] = ['mode' => $one['mode'], 'cost' => (int) round((float) ($one['cost'] ?? 0) * 100), 'plans' => array_map(
                fn (array $plan): array => ['on' => (bool) $plan['on'], 'quota' => filled($plan['quota'] ?? null) ? (int) $plan['quota'] : null], $one['plans'])];
        }
        if ($this->here()) {
            $channels = array_map(fn (array $one): array => array_diff_key($one, ['cost' => 1]), $channels);
            ToolChannels::save($this->code(), $channels);
            ToolAdmin::note(auth()->user(), $this->code(), 'channels/save', $reason, implode(', ', array_map(fn (string $name, array $one): string => $name.' '.$one['mode'], array_keys($channels), $channels)), ['channels' => $channels]);
            Notification::make()->title('Saved. It counts from now on')->success()->send();
            $this->show($this->kept());

            return;
        }
        $carriers = $this->data['carriers'];
        $extras = [];
        foreach ($this->extras as $extra) {
            $one = $this->data['extras'][$extra];
            $extras[$extra] = ['mode' => $one['mode'], 'plans' => array_map(fn (array $plan): array => ['on' => (bool) $plan['on'], 'quota' => filled($plan['quota'] ?? null) ? (int) $plan['quota'] : null], $one['plans'])];
        }
        // Only a tool that has them hears of them.
        $more = $extras === [] ? [] : ['extras' => $extras];
        // The keys do not go into the audit log.
        $answer = $this->tell('channels/save', ['channels' => $channels, 'carriers' => $carriers] + $more, $reason,
            implode(', ', array_map(fn (string $name, array $one): string => $name.' '.$one['mode'], [...array_keys($channels), ...array_keys($extras)], [...array_values($channels), ...array_values($extras)])), 'Saved. It counts from now on',
            ['channels' => $channels, 'carriers' => array_map(fn (array $account): array => ['key' => filled($account['key'] ?? null) ? 'new' : 'as before'] + $account, $carriers)] + $more);
        if ($answer !== null) {
            $this->show($answer);
        }
    }

    /** @param array<string, mixed>|null $answer */
    protected function show(?array $answer): void
    {
        $this->silent = $answer === null ? $this->problem : null;
        if ($answer === null) {
            return;
        }
        [$this->plans, $this->agencies] = [$answer['plans'], $answer['agencies']];
        $this->carriers = array_map(fn (array $account): array => ['ready' => $account['ready'], 'has_key' => $account['has_key']], $answer['carriers']);
        $this->extras = array_values(array_intersect(array_keys(self::EXTRAS), array_keys($answer['extras'] ?? [])));
        $this->form->fill([
            'extras' => array_intersect_key($answer['extras'] ?? [], array_flip($this->extras)),
            'channels' => array_map(fn (array $one): array => ['cost' => number_format($one['cost'] / 100, 2, '.', '')] + $one, $answer['channels']),
            'carriers' => array_map(fn (array $account): array => array_diff_key($account, ['ready' => 1, 'has_key' => 1]) + ['key' => null], $answer['carriers']),
        ]);
    }
}
