<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;

/**
 * Diagnostic & Clinic: who signs a report, referral fees, samples from home and the highest prices, as rules with the day they start.
 * A rule holds for every centre. It is announced to them from the day it is written, and old reports and bills keep the rule of their time.
 */
class CountryRules extends ProjectPage
{
    public const NAMES = ['signature' => 'Who signs a report', 'referral' => 'Referral fees', 'home_collection' => 'Samples taken at home', 'price_cap' => 'Highest prices of tests'];

    protected static ?string $section = 'country-rules';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Rules';

    protected static ?string $title = 'Rules of the country';

    protected string $view = 'filament.pages.software.diagnostic.rules';

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $answer = null;

    protected function getViewData(): array
    {
        $s = ($this->answer ??= $this->ask('settings'))['settings'] ?? null;

        return ['problem' => $s === null ? $this->problem : null, 'now' => $s['rules_now'] ?? [], 'rules' => $s['rules'] ?? []];
    }

    public function addRuleAction(): Action
    {
        $is = fn (string ...$kinds) => fn (Get $get): bool => in_array($get('key'), $kinds, true);

        return self::withReason(Action::make('addRule')->label('Write a rule')->icon('heroicon-o-plus')->modalDescription('It cannot start in the past and cannot be changed afterwards; write a new one instead. Centres see it 90 days ahead, so give them time.'),
            fn (array $data) => $this->write($data), [
                Select::make('key')->label('About')->options(self::NAMES)->required()->live(),
                TextInput::make('signers')->label('How many people sign')->integer()->minValue(1)->maxValue(4)->default(1)->required()->visible($is('signature')),
                TextInput::make('registered')->label('Of them registered with BMDC')->integer()->minValue(1)->maxValue(4)->default(1)->required()->visible($is('signature')),
                Toggle::make('electronic')->label('An electronic signature is allowed')->visible($is('signature')),
                Toggle::make('on_licence')->label('Signers must be named on the licence')->visible($is('signature')),
                Toggle::make('allowed')->label('Allowed')->visible($is('referral', 'home_collection')),
                Toggle::make('warning')->label('Show the warning before a centre switches it on')->default(true)->visible($is('home_collection')),
                Repeater::make('caps')->label('Highest prices')->columns(2)->minItems(1)->addActionLabel('Add a test')->visible($is('price_cap'))->helperText('The whole list: a test that is left out has no highest price from that day.')->schema([
                    TextInput::make('code')->label('Code of the test or panel')->required()->maxLength(20)->distinct(), TextInput::make('taka')->label('Taka')->numeric()->minValue(1)->step(0.01)->required(),
                ]),
                DatePicker::make('starts_on')->label('Starts on')->format('Y-m-d')->minDate(today('Asia/Dhaka'))->required(),
                Textarea::make('note')->label('What centres read, in Bangla')->required()->maxLength(500),
                TextInput::make('source')->label('Source: which order or gazette, and its date')->required()->maxLength(500),
            ])->modalWidth('lg');
    }

    /** @param array<string, mixed> $data */
    protected function write(array $data): void
    {
        $value = match ($data['key']) {
            'signature' => ['signers' => (int) $data['signers'], 'registered' => (int) $data['registered'], 'electronic' => (bool) $data['electronic'], 'on_licence' => (bool) $data['on_licence']],
            'price_cap' => collect($data['caps'])->mapWithKeys(fn (array $c): array => [$c['code'] => (int) round((float) $c['taka'] * 100)])->all(),
            default => ['allowed' => (bool) $data['allowed']] + ($data['key'] === 'home_collection' ? ['warning' => (bool) $data['warning']] : []),
        };
        $this->tell('settings/save', ['settings' => ['rule' => ['key' => $data['key'], 'value' => $value, 'starts_on' => $data['starts_on'], 'source' => $data['source'], 'note' => $data['note']]]], $data['reason'], self::NAMES[$data['key']], 'The rule is written');
        $this->answer = null;
    }

    /** @param array<string, mixed> $value */
    public static function say(string $key, array $value): string
    {
        unset($value['version']);

        return match ($key) {
            'signature' => $value['signers'].' sign, '.$value['registered'].' registered, '.($value['electronic'] ? 'electronic allowed' : 'by hand').($value['on_licence'] ? ', named on the licence' : ''),
            'price_cap' => $value === [] ? 'No highest price' : collect($value)->map(fn ($paisa, $code): string => "$code ৳".number_format($paisa / 100))->implode(', '),
            default => $value['allowed'] ? 'Allowed' : 'Not allowed',
        };
    }
}
