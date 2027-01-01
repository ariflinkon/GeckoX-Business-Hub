<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Attributes\Url;

/**
 * Garage & Parts Manager: the list of models, parts and works that every garage chooses from. A garage holds its own copy of what it took, so a change
 * here never reaches its names, prices or stock. Prices are samples of what was seen online, with their month.
 */
class ReadyList extends ProjectPage
{
    public const TYPES = ['part' => 'Parts', 'work' => 'Works', 'model' => 'Models'];

    public const VEHICLES = ['bike' => 'Motorcycle', 'car' => 'Car', 'cng' => 'CNG', 'ev' => 'Electric'];

    private const EACH_PAGE = 50;

    protected static ?string $section = 'ready-list';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationLabel = 'Ready list';

    protected static ?string $title = 'Models, parts and works';

    protected string $view = 'filament.pages.software.garage.ready-list';

    #[Url]
    public string $type = 'part';

    #[Url]
    public string $search = '';

    #[Url]
    public string $group = '';

    #[Url]
    public string $show = 'all';

    public int $sheet = 1;

    /** @var array<string, mixed>|null asked once per request */
    protected ?array $answer = null;

    public function updated(string $name): void
    {
        if ($name === 'type') {
            $this->group = '';
        }
        if ($name !== 'sheet') {
            $this->sheet = 1;
        }
    }

    public function choose(string $type): void
    {
        $this->type = isset(self::TYPES[$type]) ? $type : 'part';
        $this->updated('type');
    }

    public function turn(int $by): void
    {
        $this->sheet = max(1, $this->sheet + $by);
    }

    /** @return array<string, mixed>|null */
    protected function items(): ?array
    {
        return $this->answer ??= $this->ask('catalog', array_filter(['type' => $this->type, 'search' => $this->search, 'group' => $this->group, 'show' => $this->show, 'page' => $this->sheet, 'per_page' => self::EACH_PAGE]));
    }

    protected function getViewData(): array
    {
        $all = $this->items();
        $total = (int) ($all['total'] ?? 0);

        return ['problem' => $all === null ? $this->problem : null, 'items' => $all['items'] ?? [], 'groups' => $all['groups'] ?? [], 'proposals' => $all['proposals'] ?? [], 'total' => $total, 'sheets' => max(1, (int) ceil($total / self::EACH_PAGE))];
    }

    protected function getHeaderActions(): array
    {
        $there = fn (): bool => $this->items() !== null;

        return [
            self::withReason(Action::make('write')->label('Add')->icon('heroicon-o-plus')->visible($there)->fillForm(fn (array $arguments): array => $this->filled($arguments['item'] ?? [])),
                fn (array $data) => $this->write($data), $this->fields())->modalWidth('3xl')->modalHeading('An item of the list')->modalDescription('Garages that took it before keep their own name and price.'),
            Action::make('export')->label('Take out as CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')->visible($there)->action(function () {
                $file = $this->ask('catalog/export', ['type' => $this->type]);

                return $file === null ? null : response()->streamDownload(fn () => print ($file['csv']), $file['name'], ['Content-Type' => 'text/csv; charset=UTF-8']);
            }),
            self::withReason(Action::make('import')->label('Bring in a CSV')->icon('heroicon-o-arrow-up-tray')->color('gray')->visible($there)->modalDescription('The columns are those of the file you take out. A line with a known key changes that item, any other line adds one. If one line is wrong, nothing is changed.'),
                function (array $data): void {
                    $file = $data['file'];
                    $this->change('catalog/import', ['csv' => (string) $file->get()], $data['reason'], $file->getClientOriginalName(), 'The list was brought in', ['file' => $file->getClientOriginalName()]);
                }, [FileUpload::make('file')->label('CSV file in UTF-8')->storeFiles(false)->maxSize(3800)->required()]),
        ];
    }

    public function mergeAction(): Action
    {
        return self::withReason(Action::make('merge')->label('Merge')->color('gray')->size('sm')->modalHeading('Two names for one thing')->modalDescription('This one is hidden, and its names lead to the other one from now on.'),
            fn (array $arguments, array $data) => $this->change('catalog/merge', ['key' => $arguments['key'], 'into' => $data['into']], $data['reason'], $arguments['name'], 'Merged'), [
                Select::make('into')->label('The one that stays')->required()->searchable()->native(false)
                    ->getSearchResultsUsing(fn (string $search, array $arguments): array => array_column(array_filter($this->ask('catalog', ['type' => $this->type, 'search' => $search, 'per_page' => 30])['items'] ?? [], fn (array $i): bool => ! $i['hidden']), 'name_en', 'key'))
                    ->getOptionLabelUsing(fn (?string $value): ?string => $value),
            ]);
    }

    public function acceptAction(): Action
    {
        return self::withReason(Action::make('accept')->label('Add for everybody')->size('sm')->fillForm(fn (array $arguments): array => ['name_bn' => $arguments['name_bn'], 'name_en' => $arguments['name_en'], 'grp' => $arguments['grp']]),
            fn (array $arguments, array $data) => $this->change('catalog/decide', ['id' => (int) $arguments['id'], 'yes' => true] + array_filter(['name_bn' => $data['name_bn'], 'name_en' => $data['name_en'], 'grp' => $data['grp'] ?? null], 'filled'), $data['reason'], $data['name_en'], 'Added without a price'), [
                TextInput::make('name_bn')->label('In Bangla')->required()->maxLength(160), TextInput::make('name_en')->label('In English')->required()->maxLength(160), TextInput::make('grp')->label('Group')->maxLength(40)->helperText('Empty for a model.'),
            ]);
    }

    public function declineAction(): Action
    {
        return self::withReason(Action::make('decline')->label('No')->color('gray')->size('sm')->modalDescription('The garage that wrote it keeps it.'),
            fn (array $arguments, array $data) => $this->change('catalog/decide', ['id' => (int) $arguments['id'], 'yes' => false], $data['reason'], $arguments['name_en'], 'Not added'));
    }

    /** @param array<string, mixed> $item @return array<string, mixed> */
    private function filled(array $item): array
    {
        $item['kinds'] = array_filter(explode(',', (string) ($item['kinds'] ?? '')));

        return $item + ['type' => $this->type, 'popular' => false, 'hidden' => false, 'safety' => false, 'serial' => false];
    }

    /** @return list<Component> */
    private function fields(): array
    {
        $is = fn (string ...$types) => fn (Get $get): bool => in_array($get('type'), $types, true);
        $taka = fn (string $name, string $label): TextInput => TextInput::make($name)->label($label)->prefix('৳')->numeric()->minValue(0)->maxValue(100000000)->visible($is('part', 'work'));

        return [Grid::make(3)->schema([
            Hidden::make('key'),
            Select::make('type')->options(['part' => 'Part', 'work' => 'Work', 'model' => 'Model'])->required()->live()->selectablePlaceholder(false)->disabled(fn (Get $get): bool => filled($get('key')))->dehydrated(),
            CheckboxList::make('kinds')->label('For')->options(self::VEHICLES)->columns(2)->required()->columnSpan(2),
            TextInput::make('name_bn')->label('In Bangla')->required()->maxLength(160), TextInput::make('name_en')->label('In English')->required()->maxLength(160),
            TextInput::make('aka')->label('Other names')->maxLength(300)->helperText('With a comma between them. The search finds them too.'),
            TextInput::make('brand')->label('Brand')->maxLength(60)->required($is('model'))->visible($is('model')),
            TextInput::make('grp')->label('Group')->maxLength(40)->required($is('part', 'work'))->visible($is('part', 'work'))->helperText('A code of the groups in the filter, such as brake or oil.'),
            TextInput::make('cc')->label('cc')->regex('/^\d{2,5}(-\d{2,5})?$/')->placeholder('150 or 100-160'),
            TextInput::make('unit')->label('Unit')->maxLength(10)->placeholder('pcs, l, set …')->visible($is('part')),
            $taka('price', 'Sample price')->helperText('Empty: the garage reads "write the price".'), $taka('price_min', 'Lowest seen'), $taka('price_max', 'Highest seen')->gte('price_min'),
            TextInput::make('price_month')->label('Month of the price')->regex('/^\d{4}-\d{2}$/')->placeholder('2026-12')->visible($is('part', 'work')),
            TextInput::make('sort')->label('Place in the list')->integer()->minValue(0)->maxValue(1000000),
            Toggle::make('popular')->label('Often used'), Toggle::make('hidden')->label('Hidden'),
            Toggle::make('safety')->label('Matters for safety')->visible($is('part', 'work')), Toggle::make('serial')->label('Has a serial number')->visible($is('part')),
        ])];
    }

    /** @param array<string, mixed> $data */
    private function write(array $data): void
    {
        $item = array_diff_key($data, ['reason' => 1]);
        $item['kinds'] = implode(',', array_intersect(array_keys(self::VEHICLES), $data['kinds']));
        $this->change('catalog/save', array_filter($item, fn ($v): bool => $v !== null && $v !== ''), $data['reason'], $data['name_en'], 'Saved');
    }

    /** @param array<string, mixed> $data @param array<string, mixed>|null $details */
    private function change(string $path, array $data, string $reason, ?string $subject, string $done, ?array $details = null): void
    {
        $this->tell($path, $data, $reason, $subject, $done, $details);
        $this->answer = null;                          // drawn again with the new state
    }

    /** @param array<string, mixed> $item */
    public static function price(array $item): string
    {
        if ($item['price'] === null) {
            return 'No price';
        }
        $range = $item['price_min'] !== null && $item['price_min'] !== $item['price_max'] ? ' ('.$item['price_min'].' to '.$item['price_max'].')' : '';

        return '৳'.$item['price'].$range.($item['price_month'] ? ', '.$item['price_month'] : '');
    }
}
