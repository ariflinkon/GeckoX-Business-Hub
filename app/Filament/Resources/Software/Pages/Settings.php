<?php

namespace App\Filament\Resources\Software\Pages;

use App\Filament\Resources\Software\SoftwareResource;
use App\Models\Product;
use App\Services\OnlineTools;
use App\Services\ToolAdmin;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;

/**
 * How the project is connected, the same for every project, and below it the tool's own settings when it keeps them here
 * (Construction Management: AI providers, budgets and the notice to users). Those are stored in the tool. Keys stay in its .env file.
 */
class Settings extends ProjectPage
{
    private const REASONS = ['KEY' => 'the key is missing', 'PRICE' => 'the model has no price below', 'OFF' => 'AI is switched off'];

    private const PLANS = ['trial' => 'Free trial', 'starter' => 'Starter', 'pro' => 'Pro', 'business' => 'Business'];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $navigationLabel = 'Settings';

    protected string $view = 'filament.pages.software.settings';

    /** @var array<string, mixed>|null null while the tool does not answer */
    public ?array $data = null;

    /** @var array<string, string> provider => "set" or "missing" */
    public array $keys = [];

    public ?string $silent = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        if ($this->answers('settings')) {
            $this->show($this->ask('settings'));
        }
    }

    protected function getViewData(): array
    {
        $product = $this->getRecord();
        $code = $this->code();
        $notices = $this->answers('notices') ? $this->data('content') : null;

        return [
            'live' => $this->answers('settings'),
            'notices' => $this->answers('notices') ? $notices['announcements'] ?? [] : null,
            'noticeProblem' => $this->answers('notices') ? $this->problem : null,
            'connection' => [
                'Status' => SoftwareResource::connection($product),
                'License code' => $code ?: 'None yet',
                'Where it runs' => Product::allHosting()[$product->hosting] ?? 'Not chosen',
                'Address' => OnlineTools::is($code) ? OnlineTools::url($code) : 'None',
                'Last sync with the License Panel' => $product->license_synced_at?->diffForHumans() ?? 'Never',
            ],
            'admin' => app(OnlineTools::class)->ready($code) && filled(config("tools.$code.admin_page")) ? OnlineTools::url($code, config("tools.$code.admin_page")) : null,
            'packages' => SoftwareResource::getUrl('edit', ['record' => $product]),
            'prices' => app(OnlineTools::class)->ready($code) && filled(config("tools.$code.prices_page")) ? OnlineTools::url($code, config("tools.$code.prices_page")) : null,
        ];
    }

    public function form(Schema $schema): Schema
    {
        if ($this->isRent()) {
            return $schema->statePath('data')->components(RentSettingsForm::components());
        }
        if ($this->isGadget()) {
            return $schema->statePath('data')->components(GadgetSettingsForm::components());
        }
        if ($this->isGarage()) {
            return $schema->statePath('data')->components(GarageSettingsForm::components());
        }
        if ($this->isCosmetics()) {
            return $schema->statePath('data')->components(CosmeticsSettingsForm::components());
        }
        if ($this->isMill()) {
            return $schema->statePath('data')->components(MillSettingsForm::components());
        }
        if ($this->isAgri()) {
            return $schema->statePath('data')->components(AgriSettingsForm::components());
        }
        if ($this->isJewel()) {
            return $schema->statePath('data')->components(JewelSettingsForm::components());
        }
        if ($this->isDiagnostic()) {
            return $schema->statePath('data')->components(DiagnosticSettingsForm::components());
        }
        if ($this->isFarm()) {
            return $schema->statePath('data')->components([Section::make('Support and weather')->columns(2)->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Farmers write to it from the page Help. Empty: no number is shown. Do not put the general number of GeckoX here.'),
                TextInput::make('weather_agent')->label('Who asks for the weather')->maxLength(200)->placeholder('farmbook/1.0 https://example.com/contact')->helperText('The free weather service of MET Norway wants a name and a way to reach you. Empty: no weather and no warning of heat in the app.'),
            ])]);
        }
        if ($this->isGari()) {
            return $schema->statePath('data')->components([Section::make('Support')->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Owners write to it from the app. Empty: no number is shown.'),
            ])]);
        }

        if ($this->isDorji()) {
            return $schema->statePath('data')->components([Section::make('Support and referrals')->columns(2)->schema([
                TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Shops write to it from the page Help. Empty: no number is shown.'),
                TextInput::make('referral_percent')->label('Discount for a referral')->suffix('%')->integer()->minValue(0)->maxValue(50)->required()->helperText('A shop that brings another one gets a coupon of this size when the new one buys its first package, and so does the new one. 0: off.'),
            ])]);
        }

        if ($this->isResto()) {
            return $schema->statePath('data')->components([
                Section::make('Support and packages')->columns(2)->schema([
                    TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Restaurants write to it from the page Help. Empty: no number is shown.'),
                    TextInput::make('help_video')->label('Video that shows how to start')->url()->maxLength(300)->helperText('Shown on the page Help. Empty: no video.'),
                    TextInput::make('warn_days')->label('Warn before a package ends')->suffix('days')->integer()->minValue(1)->maxValue(60)->required(),
                    TextInput::make('referral_percent')->label('Discount for a referral')->suffix('%')->integer()->minValue(0)->maxValue(50)->required()->helperText('A restaurant that brings another one gets a coupon of this size when the new one buys its first package, and so does the new one. 0: off.'),
                ]),
                Section::make('VAT to begin with')->description('Each restaurant can change its own rates. These are the ones it starts with.')->columns(2)->schema([
                    TextInput::make('vat_restaurant')->label('Restaurant')->suffix('%')->numeric()->minValue(0)->maxValue(50)->required(),
                    TextInput::make('vat_catering')->label('Catering')->suffix('%')->numeric()->minValue(0)->maxValue(50)->required(),
                ]),
            ]);
        }

        if ($this->isAcademy()) {
            return $schema->statePath('data')->components([
                Section::make('Support and packages')->columns(2)->schema([
                    TextInput::make('support_whatsapp')->label('WhatsApp of the support')->tel()->maxLength(20)->helperText('Institutes write to it from the page Help. Empty: no number is shown.'),
                    TextInput::make('help_video')->label('Video that shows how to start')->url()->maxLength(300)->helperText('Shown on the page Help. Empty: no video.'),
                    TextInput::make('warn_days')->label('Warn before a package ends')->suffix('days')->integer()->minValue(1)->maxValue(60)->required(),
                    TextInput::make('referral_percent')->label('Discount for a referral')->suffix('%')->integer()->minValue(0)->maxValue(50)->required()->helperText('For the institute that brings another one, and for the new one, when it buys its first package. 0: off.'),
                ]),
                Section::make('Kinds of institutes')->description('Off: nobody new can choose this kind. Institutes that already use it keep everything.')->columns(4)->schema([
                    Toggle::make('kind_kg')->label('Kindergarten'), Toggle::make('kind_school')->label('School'), Toggle::make('kind_madrasa')->label('Madrasa'), Toggle::make('kind_coaching')->label('Coaching'),
                ]),
                Section::make('Rules of the government')->description('These change. Check the latest circular before you edit them.')->columns(3)->schema([
                    TextInput::make('readmission_words')->label('Fee names that give the readmission warning')->maxLength(500)->required()->helperText('With a comma between them.')->columnSpanFull(),
                    Textarea::make('readmission_text')->label('Text of that warning')->rows(3)->maxLength(1000)->required()->columnSpanFull(),
                    Textarea::make('teacher_text')->label('Warning when a coaching adds a teacher who works in a school')->rows(3)->maxLength(1000)->required()->columnSpanFull(),
                    TextInput::make('extra_most')->label('Extra classes: most students')->integer()->minValue(1)->maxValue(500)->required(),
                    TextInput::make('extra_classes')->label('Fewest classes a month')->integer()->minValue(1)->maxValue(60)->required(),
                    TextInput::make('extra_teacher')->label('Share of the teacher')->suffix('%')->integer()->minValue(0)->maxValue(100)->required(),
                    TextInput::make('extra_metro')->label('Highest fee, metropolitan city')->prefix('৳')->integer()->minValue(0)->required(),
                    TextInput::make('extra_district')->label('Highest fee, district town')->prefix('৳')->integer()->minValue(0)->required(),
                    TextInput::make('extra_other')->label('Highest fee, elsewhere')->prefix('৳')->integer()->minValue(0)->required(),
                ]),
            ]);
        }

        return $schema->statePath('data')->components([
            Section::make('AI')->schema([
                Toggle::make('ai_on')->label('AI is on')->helperText('The main switch. Off: everyone writes logs by hand.'),
                CheckboxList::make('ai_plans')->label('Packages with voice and photo AI')->options(self::PLANS)->columns(4)
                    ->helperText('None chosen: nobody records, and no package uses it. It needs a paid Gemini key. When you add a package, write it in that package in Catalog, Products too.'),
                Toggle::make('ai_text')->label('Drafts from typed notes, for everyone else')
                    ->helperText('Works with a free Gemini key. Google may then use and read the notes, and the app says so and asks first. With a paid key every draft costs money.'),
                ...array_map(fn (string $step, string $label) => Grid::make(4)->schema([
                    Select::make("ai_steps.$step.provider")->label($label)->options(['gemini' => 'Google Gemini'] + ($step === 'transcribe' ? ['soniox' => 'Soniox'] : []))->required()->selectablePlaceholder(false),
                    TextInput::make("ai_steps.$step.model")->label('Model')->required()->maxLength(60)->regex('/^[a-z0-9.\-]+$/')->columnSpan(2),
                    Select::make("ai_steps.$step.thinking")->label('Thinking')->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'])->required()->selectablePlaceholder(false),
                ]), array_keys(self::STEPS), self::STEPS),
            ]),
            Section::make('Limits')->columns(3)->schema([
                TextInput::make('ai_budget_day_usd')->label('Budget per day, all customers')->prefix('$')->numeric()->minValue(0)->maxValue(10000)->required(),
                TextInput::make('ai_budget_company_day_usd')->label('Budget per day, one customer')->prefix('$')->numeric()->minValue(0)->maxValue(10000)->required(),
                TextInput::make('audio_days')->label('Keep recordings')->suffix('days')->integer()->minValue(7)->maxValue(3650)->required()->helperText('The written words stay.'),
            ]),
            Section::make('Model prices')->description('In US dollars. The budget is counted with these, and a model without a price is not used.')->collapsed()->schema([
                Repeater::make('prices')->hiddenLabel()->columns(5)->addActionLabel('Add a price')->reorderable(false)->schema([
                    TextInput::make('model')->required()->maxLength(60)->regex('/^[a-z0-9.\-]+$/'),
                    DatePicker::make('from')->label('From')->required()->format('Y-m-d'),
                    TextInput::make('input')->label('1M tokens in')->numeric()->minValue(0),
                    TextInput::make('output')->label('1M tokens out')->numeric()->minValue(0),
                    TextInput::make('minute')->label('Minute of sound')->numeric()->minValue(0),
                ]),
            ]),
            Section::make('Notice to users')->description('Shown at the top of the app. Leave both empty for no notice.')->columns(2)->schema([
                Textarea::make('notice.text_bn')->label('In Bangla')->maxLength(500)->requiredWith('data.notice.text_en'),
                Textarea::make('notice.text_en')->label('In English')->maxLength(500)->requiredWith('data.notice.text_bn'),
                DateTimePicker::make('notice.ends_at')->label('Until')->seconds(false)->timezone('Asia/Dhaka')->helperText('Dhaka time. Empty: until you remove it.'),
            ]),
        ]);
    }

    public function announceAction(): Action
    {
        return self::withReason(Action::make('announce')->label('Add a notice')->icon('heroicon-o-megaphone')->modalDescription('Shown at the top of the app to every user.'),
            fn (array $data) => $this->tell('content/announce', array_filter(['title' => $data['title'], 'body' => $data['body'], 'ends_at' => $data['ends_at'] ?? null], 'filled'), $data['reason'], $data['title'], 'The notice is shown now'), [
                TextInput::make('title')->required()->maxLength(200),
                Textarea::make('body')->label('Text')->required()->maxLength(1000)->rows(4),
                DatePicker::make('ends_at')->label('Last day')->format('Y-m-d')->after('today')->helperText('Empty: until you end it.'),
            ]);
    }

    public function endNoticeAction(): Action
    {
        return self::withReason(Action::make('endNotice')->label('End')->color('gray')->size('sm'),
            fn (array $arguments, array $data) => $this->tell('content/end', ['announcement' => (int) $arguments['id']], $data['reason'], $arguments['title'], 'The notice is no longer shown'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('test')->label('Test the connection')->icon('heroicon-o-signal')->color('gray')->visible(fn () => $this->data !== null && ! $this->isRent() && ! $this->isJewel() && ! $this->isDiagnostic() && ! $this->isFarm() && ! $this->isGari() && ! $this->isDorji() && ! $this->isGadget() && ! $this->isGarage() && ! $this->isCosmetics() && ! $this->isAgri() && ! $this->isMill() && ! $this->isResto() && ! $this->isAcademy())->modalDescription('Asks the provider one very small question with the saved settings.')
                ->schema([Select::make('step')->options(self::STEPS)->default('extract')->required()->selectablePlaceholder(false), self::reason()])->modalWidth('md')
                ->action(fn (array $data) => $this->test($data['step'], $data['reason'])),
            Action::make('save')->label('Save changes')->icon('heroicon-o-check')->visible(fn () => $this->data !== null)
                // A mistake in the form shows before the reason is asked for.
                ->mountUsing(function (Schema $schema): void {
                    $this->form->validate();
                    $schema->fill();
                })
                ->schema([self::reason()])->modalWidth('md')->action(fn (array $data) => $this->save($data['reason'])),
        ];
    }

    /** Landlord & Rent Manager has rules and limits instead of AI steps. */
    protected function isRent(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'rent';
    }

    /** Jewellery Shop Manager: messages, the assistant and the legal lock. */
    protected function isJewel(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'jewel';
    }

    /** Diagnostic & Clinic: the support phone, and the lists of tests, machines and formulas that every centre can use. */
    protected function isDiagnostic(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'diagnostic';
    }

    /** Farm: the number of the support and the contact that the weather service asks for. */
    protected function isFarm(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'farm';
    }

    /** Vehicle Owner Manager: the number of the support. */
    protected function isGari(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'gari';
    }

    /** Dorji & Tailors: the number of the support and the discount for a referral. */
    protected function isDorji(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'dorji';
    }

    /** Mobile Shop Manager: the rules of NEIR, the texts of the papers and the keys of what it can be connected with. */
    protected function isGadget(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'gadget';
    }

    /** Garage & Parts Manager: the kinds of business, VAT, the notes beside prices and papers, and the support. */
    protected function isGarage(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'garage';
    }

    /** SajGhor: the kinds of business, VAT, the note beside banned products, and the support. */
    protected function isCosmetics(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'cosmetics';
    }

    /** KrishiGhor: the kinds of business, switches of features, notes, and the support. */
    protected function isAgri(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'agri';
    }

    /** Rice Mill Manager: the kinds of business, switches of features, notes, the support and the key for Google Drive. */
    protected function isMill(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'mill';
    }

    /** Restaurant & Fast Food: support, warning, referral and the VAT to begin with. */
    protected function isResto(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'resto';
    }

    /** School, Madrasa & Coaching: support, the kinds on sale and the rules of the government. */
    protected function isAcademy(): bool
    {
        return config("tools.{$this->code()}.settings_form") === 'academy';
    }

    public function save(string $reason): void
    {
        $values = $this->form->getState();
        if ($this->isAcademy()) {
            $numbers = ['warn_days', 'referral_percent', 'extra_most', 'extra_classes', 'extra_teacher', 'extra_metro', 'extra_district', 'extra_other'];
            $kinds = ['kind_kg', 'kind_school', 'kind_madrasa', 'kind_coaching'];
            $settings = [];
            foreach (['support_whatsapp', 'help_video', 'readmission_words', 'readmission_text', 'teacher_text', ...$numbers, ...$kinds] as $name) {
                $value = $values[$name] ?? null;
                $settings[$name] = in_array($name, $numbers, true) ? (int) $value : (in_array($name, $kinds, true) ? (bool) $value : $value);
            }
            $answer = $this->tell('settings/save', ['settings' => $settings], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isResto()) {
            $answer = $this->tell('settings/save', ['settings' => ['support_whatsapp' => $values['support_whatsapp'] ?? null, 'help_video' => $values['help_video'] ?? null, 'warn_days' => (int) $values['warn_days'],
                'referral_percent' => (int) $values['referral_percent'], 'vat_restaurant' => (float) $values['vat_restaurant'], 'vat_catering' => (float) $values['vat_catering']]], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isDorji()) {
            $answer = $this->tell('settings/save', ['settings' => ['support_whatsapp' => $values['support_whatsapp'] ?? null, 'referral_percent' => (int) $values['referral_percent']]], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isAgri() || $this->isMill()) {
            [$settings, $kept] = $this->isMill() ? MillSettingsForm::values($values) : AgriSettingsForm::values($values);
            $answer = $this->tell('settings/save', ['settings' => $settings], $reason, null, 'Saved', ['settings' => $kept]);
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isGadget() || $this->isGarage() || $this->isCosmetics()) {
            [$settings, $kept] = $this->isGarage() ? GarageSettingsForm::values($values) : ($this->isCosmetics() ? CosmeticsSettingsForm::values($values) : GadgetSettingsForm::values($values));
            $answer = $this->tell('settings/save', ['settings' => $settings], $reason, null, 'Saved', ['settings' => $kept]);
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isGari()) {
            $answer = $this->tell('settings/save', ['settings' => ['support_whatsapp' => $values['support_whatsapp'] ?? null]], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isFarm()) {
            $answer = $this->tell('settings/save', ['settings' => ['support_whatsapp' => $values['support_whatsapp'] ?? null, 'weather_agent' => $values['weather_agent'] ?? null]], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isDiagnostic()) {
            $answer = $this->tell('settings/save', ['settings' => DiagnosticSettingsForm::values($values)], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isJewel()) {
            $answer = $this->tell('settings/save', ['settings' => JewelSettingsForm::values($values)], $reason, null, 'Saved');
            if ($answer !== null) {
                $this->show($answer);
            }

            return;
        }
        if ($this->isRent()) {
            $answer = $this->tell('settings/save', ['settings' => RentSettingsForm::values($values)], $reason, null, 'Saved');
            if ($answer !== null) {
                RentSettingsForm::saveLimits($values);
                $this->show($answer);
            }

            return;
        }
        $prices = [];
        foreach ($values['prices'] ?? [] as $row) {
            $prices[$row['model']][] = ['from' => $row['from']] + array_map('floatval', array_filter(array_intersect_key($row, array_flip(['input', 'output', 'minute'])), 'filled'));
        }
        $notice = array_filter($values['notice'] ?? [], 'filled');
        $answer = $this->tell('settings/save', ['settings' => [
            'ai_on' => (bool) $values['ai_on'], 'ai_plans' => array_values($values['ai_plans'] ?? []), 'ai_text' => (bool) ($values['ai_text'] ?? false), 'ai_steps' => $values['ai_steps'], 'ai_prices' => (object) $prices,
            'ai_budget_day_usd' => (float) $values['ai_budget_day_usd'], 'ai_budget_company_day_usd' => (float) $values['ai_budget_company_day_usd'], 'audio_days' => (int) $values['audio_days'],
            'announcement' => isset($notice['text_bn'], $notice['text_en']) ? $notice : null,
        ]], $reason, null, 'Saved');
        if ($answer !== null) {
            $this->show($answer);
        }
    }

    protected function test(string $step, string $reason): void
    {
        try {
            $answer = app(ToolAdmin::class)->change(auth()->user(), $this->code(), 'settings/test', ['step' => $step], $reason, $step, 45);
        } catch (\RuntimeException $e) {
            Notification::make()->title('Not tested')->body($e->getMessage())->danger()->send();

            return;
        }
        $answer['works']
            ? Notification::make()->title(self::STEPS[$step].' works')->body(number_format($answer['milliseconds'] / 1000, 1).' seconds')->success()->send()
            : Notification::make()->title(self::STEPS[$step].' does not work')->body('Reason: '.(self::REASONS[$answer['reason']] ?? $answer['reason']).'.')->danger()->persistent()->send();
    }

    /** @param array<string, mixed>|null $answer */
    protected function show(?array $answer): void
    {
        $this->silent = $answer === null ? $this->problem : null;
        if ($answer === null) {
            return;
        }
        $this->keys = array_map(fn (array $provider): string => $provider['key'], $answer['providers']);
        $values = $answer['settings'];
        if ($this->isAgri() || $this->isMill()) {
            $this->keys = [];
            $this->form->fill($this->isMill() ? MillSettingsForm::state($values) : AgriSettingsForm::state($values));

            return;
        }
        if ($this->isFarm() || $this->isGari() || $this->isDorji() || $this->isGadget() || $this->isGarage() || $this->isCosmetics() || $this->isResto() || $this->isAcademy()) {
            $this->keys = [];
            $this->form->fill($this->isGarage() ? GarageSettingsForm::state($values) : ($this->isCosmetics() ? CosmeticsSettingsForm::state($values) : $values));

            return;
        }
        if ($this->isRent()) {
            $this->form->fill($values + RentSettingsForm::limits());

            return;
        }
        if ($this->isDiagnostic()) {
            $this->form->fill(DiagnosticSettingsForm::state($values));

            return;
        }
        if ($this->isJewel()) {
            $this->form->fill(array_diff_key($values, ['rules' => 1]));

            return;
        }
        $prices = [];
        foreach ($values['ai_prices'] as $model => $rows) {
            foreach ($rows as $row) {
                $prices[] = ['model' => $model] + $row + ['input' => null, 'output' => null, 'minute' => null];
            }
        }
        $notice = $answer['announcement'];
        $this->form->fill(array_diff_key($values, ['ai_prices' => 1]) + ['prices' => $prices, 'notice' => ['text_bn' => $notice['text_bn'] ?? null, 'text_en' => $notice['text_en'] ?? null, 'ends_at' => isset($notice['ends_at']) ? Carbon::parse($notice['ends_at'])->toDateTimeString() : null]]);
    }
}
