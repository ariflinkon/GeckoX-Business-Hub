<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;

/** Jewellery Shop Manager: VAT, minimum making charge and old-gold deductions as dated rules. A change is a new rule from a date, so old memos keep theirs. */
class GoldRules extends ProjectPage
{
    private const HINTS = ['percent' => 'In percent, such as 8', 'money' => 'In taka', 'base' => '0: the announced price. 1: the price without VAT', 'papers' => 'Kept by GeckoX in the tool'];

    protected static ?string $section = 'rates';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Rules';

    protected string $view = 'filament.pages.software.jewel.rules';

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $settings = null;

    /** @return array<string, mixed>|null */
    protected function settings(): ?array
    {
        return $this->settings ??= $this->ask('settings');
    }

    protected function getViewData(): array
    {
        $answer = $this->settings();

        return ['problem' => $answer === null ? $this->problem : null, 'rules' => $answer['settings']['rules'] ?? []];
    }

    public function addRuleAction(): Action
    {
        $kinds = fn (): array => array_values(array_filter($this->settings()['kinds'] ?? [], fn (array $kind): bool => $kind['type'] !== 'papers'));

        return self::withReason(Action::make('addRule')->label('Add a rule')->icon('heroicon-o-plus')->modalDescription('It is used from its start on. It may start in the future. Shops with a rule of their own keep that one.'),
            fn (array $data) => $this->change(['add' => ['kind' => $data['kind'], 'metal' => $data['metal'], 'value' => (string) $data['value'], 'from' => Carbon::parse($data['from'], 'UTC')->timezone('Asia/Dhaka')->format('Y-m-d H:i'), 'source_bn' => $data['source_bn'], 'source_en' => $data['source_en']]], $data['reason'], $data['source_en'], 'The rule is used from its start on'), [
                Select::make('kind')->label('Rule')->options(fn (): array => array_column($kinds(), 'name', 'key'))->required()->live(),
                Select::make('metal')->options(fn (Get $get): array => array_map(ucfirst(...), array_combine($metals = collect($kinds())->firstWhere('key', $get('kind'))['metals'] ?? [], $metals)))->required(),
                TextInput::make('value')->numeric()->minValue(0)->required()->helperText(fn (Get $get): ?string => self::HINTS[collect($kinds())->firstWhere('key', $get('kind'))['type'] ?? ''] ?? null),
                DateTimePicker::make('from')->label('In force from')->seconds(false)->timezone('Asia/Dhaka')->required()->helperText('Dhaka time'),
                TextInput::make('source_bn')->label('Source, Bangla')->required()->maxLength(400),
                TextInput::make('source_en')->label('Source, English')->required()->maxLength(400)->helperText('The notice and its date. Shops see it beside the rule.'),
            ])->modalWidth('lg');
    }

    public function confirmRuleAction(): Action
    {
        return self::withReason(Action::make('confirmRule')->label('Confirm')->size('sm')->modalDescription('You have seen the original notice, and value and date are right. Shops no longer see "check this" beside it.'),
            fn (array $arguments, array $data) => $this->change(['confirm' => [$arguments['id']]], $data['reason'], $arguments['name'], 'The rule is confirmed'));
    }

    public function removeRuleAction(): Action
    {
        return self::withReason(Action::make('removeRule')->label('Remove')->size('sm')->color('danger')->modalDescription('For a rule entered by mistake. The one before it counts again. Memos that were made do not change.'),
            fn (array $arguments, array $data) => $this->change(['remove' => [$arguments['id']]], $data['reason'], $arguments['name'], 'The rule is removed'));
    }

    /** @param array{type: string, value: int, kind: string} $rule */
    public static function value(array $rule): string
    {
        return match ($rule['type']) {
            'percent' => rtrim(rtrim(number_format($rule['value'] / 100, 2, '.', ''), '0'), '.').'%', 'money' => '৳'.number_format($rule['value'] / 100), 'base' => $rule['value'] === 0 ? 'The announced price' : 'The price without VAT', default => 'See docs/RULES.md in the tool',
        };
    }

    /** @param array<string, mixed> $settings */
    protected function change(array $settings, string $reason, string $subject, string $done): void
    {
        $this->tell('settings/save', ['settings' => $settings], $reason, $subject, $done);
        $this->settings = null;
    }
}
