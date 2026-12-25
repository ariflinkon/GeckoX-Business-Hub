<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Attributes\Url;

/**
 * What a tool may not guess: standards of breeds, vaccine plans, medicines, nutrients, market prices, warnings and services. Which lists there are
 * and which columns they have is told by the tool. Every version has a source and the name of who approved it; it is never changed, only followed
 * by a new one, and nobody sees it before it is approved.
 */
class SourcedLists extends ProjectPage
{
    protected static ?string $section = 'lists';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Lists';

    protected static ?string $title = 'Lists with a source';

    protected string $view = 'filament.pages.software.lists';

    #[Url]
    public string $kind = '';

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $answer = null;

    /** Who goes by these lists. */
    protected function readers(): string
    {
        return config("tools.{$this->code()}.list_readers", 'Farmers');
    }

    /** @return array<string, mixed>|null */
    protected function lists(): ?array
    {
        return $this->answer ??= $this->ask('lists');
    }

    protected function getViewData(): array
    {
        $all = $this->lists();
        $kinds = $all['kinds'] ?? [];
        $kind = isset($kinds[$this->kind]) ? $this->kind : (string) array_key_first($kinds);

        return ['readers' => $this->readers(), 'problem' => $all === null ? $this->problem : null, 'kinds' => $kinds, 'now' => $kind, 'items' => array_values(array_filter($all['items'] ?? [], fn (array $l): bool => $l['kind'] === $kind)),
            'waiting' => array_count_values(array_column(array_filter($all['items'] ?? [], fn (array $l): bool => $l['approved_at'] === null && ! $l['withdrawn']), 'kind'))];
    }

    protected function getHeaderActions(): array
    {
        return [self::withReason(Action::make('write')->label('Write a list')->icon('heroicon-o-plus')->visible(fn (): bool => $this->lists() !== null)
            ->modalDescription('It is seen by nobody until it is approved. A list that is there already is not changed: this becomes its next version.')
            ->fillForm(fn (array $arguments): array => ['kind' => $arguments['kind'] ?? ($this->getViewData()['now'] ?: null), 'code' => $arguments['code'] ?? null, 'name' => $arguments['name'] ?? null, 'starts_on' => today('Asia/Dhaka')->format('Y-m-d')]),
            fn (array $data) => $this->write($data), $this->fields())->modalWidth('3xl')];
    }

    /** @return list<Component|Field> */
    private function fields(): array
    {
        $kind = fn (Get $get): array => $this->lists()['kinds'][$get('kind')] ?? ['fields' => [], 'columns' => [], 'must' => [], 'help' => ''];
        $has = fn (string $field) => fn (Get $get): bool => in_array($field, $kind($get)['fields'], true);
        $same = fn (array $of): array => array_combine($of, array_map(fn (string $x): string => ucfirst(str_replace('_', ' ', $x)), $of));
        $places = fn (): array => array_column($this->lists()['districts'] ?? [], 'id');

        return [
            Select::make('kind')->label('List')->options(fn (): array => array_column(array_map(fn (string $k, array $v): array => [$k, $v['name']], array_keys($this->lists()['kinds'] ?? []), $this->lists()['kinds'] ?? []), 1, 0))->required()->live(),
            Select::make('code')->label('Next version of')->placeholder('A new list')->options(fn (Get $get): array => collect($this->lists()['items'] ?? [])->where('kind', $get('kind'))->unique('code')->pluck('name', 'code')->all()),
            TextInput::make('name')->label('Name')->required()->maxLength(160)->helperText("{$this->readers()} read this."),
            TextInput::make('source')->label('Source')->required()->minLength(5)->maxLength(1000)->helperText("The book, the label or the office, with its year or address. {$this->readers()} read it beside the numbers."),
            DatePicker::make('starts_on')->label('Counts from')->format('Y-m-d')->required(),
            Select::make('data.kind')->label('For which animal')->options(fn (): array => $same($this->lists()['animals'] ?? []))->required()->visible($has('kind')),
            Select::make('data.kinds')->label('For which animals')->multiple()->options(fn (): array => $same($this->lists()['animals'] ?? []))->visible($has('kinds')),
            Textarea::make('data.words')->label('What '.strtolower($this->readers()).' read')->required()->maxLength(600)->rows(3)->visible($has('words')),
            TextInput::make('data.what')->label('What it is')->required()->maxLength(120)->visible($has('what')),
            TextInput::make('data.phone')->label('Public phone number')->tel()->maxLength(20)->visible($has('phone')),
            Select::make('data.district')->label('District')->placeholder('The whole country')->searchable()->options(fn (): array => array_combine($places(), $places()))->visible($has('district'))->live(),
            Select::make('data.upazila')->label('Upazila')->searchable()->visible($has('upazila'))
                ->options(fn (Get $get): array => ($of = collect($this->lists()['districts'] ?? [])->firstWhere('id', $get('data.district'))['upazilas'] ?? []) === [] ? [] : array_combine($of, $of)),
            DatePicker::make('data.until')->label('Last day')->format('Y-m-d')->visible($has('until')),
            Section::make('The table')->visible(fn (Get $get): bool => $kind($get)['columns'] !== [])->schema([
                Text::make(fn (Get $get): string => $kind($get)['help'].' Columns: '.implode(', ', array_map(fn (string $c): string => $c.(in_array($c, $kind($get)['must'], true) ? ' (needed)' : ''), $kind($get)['columns'])).'.'
                    .(in_array('what', $kind($get)['columns'], true) ? ' In "what" write one of: '.implode(', ', $this->lists()['what'] ?? []).'.' : '')),
                Textarea::make('rows')->label('Copy from Excel and paste, with the names of the columns in the first line')->required()->rows(12)->maxLength(400000)->extraInputAttributes(['style' => 'font-family:monospace;white-space:pre;overflow-x:auto']),
            ]),
        ];
    }

    /** @param array<string, mixed> $data */
    protected function write(array $data): void
    {
        $list = ['kind' => $data['kind'], 'name' => $data['name'], 'code' => $data['code'] ?? null, 'source' => $data['source'], 'starts_on' => $data['starts_on'], 'rows' => $data['rows'] ?? '', 'data' => array_filter($data['data'] ?? [], fn ($v): bool => filled($v))];
        // The table itself is kept in the tool. The audit log keeps how long it was.
        $answer = $this->tell('lists/save', $list, $data['reason'], $data['name'], 'Written. It waits to be approved.', ['rows' => substr_count(trim($list['rows']), "\n")] + $list);
        if ($answer !== null) {
            $this->kind = $data['kind'];
            $this->answer = $answer;
        }
    }

    public function lookAction(): Action
    {
        return Action::make('look')->label('Look')->color('gray')->size('sm')->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalWidth('5xl')
            ->modalHeading(fn (array $arguments): string => $arguments['name'] ?? '')
            ->modalContent(fn (array $arguments) => view('filament.pages.software.list', ['one' => $this->ask('lists/one', ['id' => (int) $arguments['id']]), 'problem' => $this->problem]));
    }

    public function approveAction(): Action
    {
        return self::withReason(Action::make('approve')->label('Approve')->size('sm')->icon('heroicon-o-check')->modalDescription(fn (array $arguments): string => ($arguments['expert'] ?? false)
            ? 'Farmers go by these numbers with living animals and with food that people eat. A vet or animal scientist must have compared them with the source.' : "{$this->readers()} see it from the day it counts."),
            fn (array $arguments, array $data) => $this->done('lists/approve', ['id' => (int) $arguments['id'], 'by' => $data['by']], $data['reason'], $arguments['name'], 'Approved'), [
                TextInput::make('by')->label('Who compared it with the source')->helperText('Name and degree or office.')->required()->minLength(3)->maxLength(120),
            ]);
    }

    public function withdrawAction(): Action
    {
        return self::withReason(Action::make('withdraw')->label('Withdraw')->size('sm')->color('danger')->modalDescription($this->readers() === 'Farmers' ? 'It is no longer offered. Batches that began with it, and entries that were filled in with it, stay as they are.' : "{$this->readers()} no longer see it. What was entered stays as it is."),
            fn (array $arguments, array $data) => $this->done('lists/withdraw', ['id' => (int) $arguments['id']], $data['reason'], $arguments['name'], 'Withdrawn'));
    }

    /** @param array<string, mixed> $data */
    private function done(string $path, array $data, string $reason, string $name, string $words): void
    {
        $this->answer = $this->tell($path, $data, $reason, $name, $words) ?? $this->answer;
    }
}
