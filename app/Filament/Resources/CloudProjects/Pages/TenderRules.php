<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;

/** Tender Match Engine: how a tender is matched to a company. Every change is a new version that can be taken back. */
class TenderRules extends ProjectPage
{
    public const FACTORS = ['work_type' => 'Work type', 'past_work' => 'Past work', 'district' => 'District', 'value' => 'Value', 'method_time' => 'Method and time'];

    private const TEMPLATES = ['e-PW2A' => 'open, up to Tk 5 crore', 'e-PW2B' => 'limited tendering', 'e-PW3' => 'open, above Tk 5 crore', 'e-PW3A' => 'one stage, two envelopes'];

    protected static ?string $section = 'rules';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static ?string $navigationLabel = 'Matching rules';

    protected string $view = 'filament.pages.cloud-project.tender.rules';

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $rules = null;

    /** @return array<string, mixed>|null */
    protected function rules(): ?array
    {
        return $this->rules ??= $this->data('rules');
    }

    protected function getViewData(): array
    {
        $rules = $this->rules();

        return ['problem' => $rules === null ? $this->problem : null, 'factors' => self::FACTORS, 'names' => self::TEMPLATES] + ($rules ?? []);
    }

    public function weightsAction(): Action
    {
        return self::withReason(Action::make('weights')->label('Change the weights')->icon('heroicon-o-pencil-square')->modalDescription('They must add up to 100.')->fillForm(fn () => ['weights' => $this->rules()['active']['weights'] ?? []]),
            fn (array $data) => $this->change('rules/weights', ['weights' => array_map(intval(...), $data['weights']), 'note' => mb_substr($data['reason'], 0, 250)], $data['reason'], null, 'The new weights are used now'), [
                Grid::make(2)->schema(array_map(fn (string $key, string $label) => TextInput::make("weights.$key")->label($label)->integer()->minValue(0)->maxValue(100)->required(), array_keys(self::FACTORS), self::FACTORS)),
            ]);
    }

    public function addPhraseAction(): Action
    {
        return self::withReason(Action::make('addPhrase')->label('Add a phrase')->icon('heroicon-o-plus')->modalDescription('All open tenders are matched again after this.'),
            fn (array $data) => $this->change('phrases/add', ['work_type_code' => $data['work_type_code'], 'phrase' => $data['phrase'], 'negative' => (bool) $data['negative']], $data['reason'], $data['phrase'], 'Phrase added'), [
                Select::make('work_type_code')->label('Work type')->options(fn () => array_column($this->rules()['types'] ?? [], 'name_en', 'code'))->required(),
                TextInput::make('phrase')->required()->minLength(2)->maxLength(120),
                Checkbox::make('negative')->label('This phrase rules the type out'),
            ]);
    }

    public function removePhraseAction(): Action
    {
        return self::withReason(Action::make('removePhrase')->label('Remove')->modalHeading(fn (array $arguments) => 'Remove "'.$arguments['phrase'].'"')->color('danger')->modalDescription('All open tenders are matched again after this.'),
            fn (array $arguments, array $data) => $this->change('phrases/delete', ['phrase' => (int) $arguments['id']], $data['reason'], $arguments['phrase'], 'Phrase removed'));
    }

    /** What the phrases make of a title. Nothing is saved. */
    public function tryTitleAction(): Action
    {
        return Action::make('tryTitle')->label('Try a title')->icon('heroicon-o-beaker')->color('gray')->modalWidth('md')->schema([TextInput::make('title')->label('Tender title')->required()->maxLength(1000)])
            ->action(function (array $data): void {
                $found = $this->data('rules/preview', $data);
                $names = array_column($this->rules()['types'] ?? [], 'name_en', 'code');
                $this->result($found, fn () => $found === [] ? 'Work type not recognised' : implode(', ', array_map(fn (string $type, string $phrase) => ($names[$type] ?? $type)." ($phrase)", array_keys($found), $found)));
            });
    }

    public function restoreAction(): Action
    {
        return self::withReason(Action::make('restore')->label('Use this one')->color('gray')->size('sm')->modalDescription('The weights and phrases of this version come back.'),
            fn (array $arguments, array $data) => $this->change('rules/restore', ['version' => (int) $arguments['id']], $data['reason'], 'Version '.$arguments['id'], 'This version is used now'));
    }

    public function addAliasAction(): Action
    {
        return self::withReason(Action::make('addAlias')->label('Add a spelling')->icon('heroicon-o-plus'),
            fn (array $data) => $this->change('aliases/add', ['alias' => $data['alias'], 'district_code' => $data['district_code']], $data['reason'], $data['alias'], 'Spelling added'), [
                TextInput::make('alias')->label('As written in the notice')->required()->maxLength(80),
                Select::make('district_code')->label('District')->options(fn () => array_column($this->rules()['districts'] ?? [], 'name_en', 'code'))->searchable()->required(),
            ]);
    }

    public function editTemplateAction(): Action
    {
        return self::withReason(Action::make('editTemplate')->label('Edit')->color('gray')->size('sm')->modalHeading(fn (array $arguments) => 'Template '.$arguments['code'])->modalDescription('Saved as a new version and used at once.')
            ->fillForm(fn (array $arguments) => ['definition' => $this->definition((int) $arguments['id'])]),
            fn (array $arguments, array $data) => $this->change('templates/save', ['template' => (int) $arguments['id'], 'definition' => $data['definition']], $data['reason'], $arguments['code'], 'Saved as a new version'),
            [Textarea::make('definition')->label('Template (JSON)')->rows(18)->required()->json()->maxLength(20000)->extraInputAttributes(['style' => 'font-family:monospace;font-size:.8rem', 'spellcheck' => 'false'])])->modalWidth('3xl');
    }

    public function testTemplateAction(): Action
    {
        return Action::make('testTemplate')->label('Test')->color('gray')->size('sm')->modalHeading(fn (array $arguments) => 'Test template '.$arguments['code'])
            ->schema([Textarea::make('text')->label('Data sheet text to test with')->rows(10)->required()->maxLength(100000)])
            ->action(function (array $arguments, array $data): void {
                $found = $this->data('templates/test', ['text' => $data['text'], 'definition' => $this->definition((int) $arguments['id'])]);
                $this->result($found, fn () => collect($found)->map(fn (array $row) => TenderReports::label($row['key']).' ('.$row['clause'].'): '.(is_scalar($row['value'] ?? null) ? $row['value'] : ($row['value'] === null ? 'not found' : json_encode($row['value'], JSON_UNESCAPED_UNICODE))))->map(fn (string $line) => e($line))->implode('<br>'));
            });
    }

    public function useTemplateAction(): Action
    {
        return self::withReason(Action::make('useTemplate')->label('Change the version')->color('gray')->size('sm')->modalHeading(fn (array $arguments) => 'Template '.$arguments['code'])->fillForm(fn (array $arguments) => ['version' => $this->template((int) $arguments['id'])['active_version'] ?? null]),
            fn (array $arguments, array $data) => $this->change('templates/activate', ['template' => (int) $arguments['id'], 'version' => (int) $data['version']], $data['reason'], $arguments['code'], 'This version is used now'), [
                Select::make('version')->required()->options(fn () => collect($this->template((int) ($this->mountedActions[0]['arguments']['id'] ?? 0))['versions'] ?? [])->mapWithKeys(fn (array $v) => [$v['version'] => 'Version '.$v['version'].', '.self::time($v['at'])])->all()),
            ]);
    }

    /** @return array<string, mixed>|null */
    protected function template(int $id): ?array
    {
        return collect($this->rules()['templates'] ?? [])->firstWhere('id', $id);
    }

    protected function definition(int $id): string
    {
        $template = $this->template($id);

        return (string) json_encode(collect($template['versions'] ?? [])->firstWhere('version', $template['active_version'] ?? null)['definition'] ?? (object) [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<mixed>|null $found */
    protected function result(?array $found, Closure $text): void
    {
        $found === null
            ? Notification::make()->title('Not tested')->body($this->problem)->danger()->send()
            : Notification::make()->title('Result')->body($text())->info()->persistent()->send();
    }

    /** @param array<string, mixed> $data */
    protected function change(string $path, array $data, string $reason, ?string $subject, string $done): void
    {
        $this->tell($path, $data, $reason, $subject, $done);
        $this->rules = null;
    }
}
