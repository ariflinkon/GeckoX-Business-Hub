<?php

namespace App\Filament\Resources\Software\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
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
 * SajGhor: the products every shop chooses from, and the products an agency has warned of or banned. The list has no price and no barcode, and a warning
 * counts only with the agency, the day and the address of its notice.
 */
class CosmeticsList extends ProjectPage
{
    public const TYPES = ['product' => 'Products', 'warn' => 'Warned and banned'];

    public const GROUPS = ['skin' => 'Skin', 'makeup' => 'Make-up', 'hair' => 'Hair', 'perfume' => 'Perfume and attar', 'bath' => 'Bath', 'nail' => 'Nails', 'men' => 'Men', 'baby' => 'Baby', 'mehendi' => 'Mehendi', 'tools' => 'Tools', 'fancy' => 'Fancy and gifts'];

    private const EACH_PAGE = 50;

    protected static ?string $section = 'cosmetics-list';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationLabel = 'Ready list and warnings';

    protected static ?string $title = 'Ready list and warnings';

    protected string $view = 'filament.pages.software.cosmetics.list';

    #[Url]
    public string $type = 'product';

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
        if ($name !== 'sheet') {
            $this->sheet = 1;
        }
    }

    public function choose(string $type): void
    {
        $this->type = isset(self::TYPES[$type]) ? $type : 'product';
        $this->group = '';
        $this->sheet = 1;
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

        return ['problem' => $all === null ? $this->problem : null, 'items' => $all['items'] ?? [], 'proposals' => $all['proposals'] ?? [], 'total' => $total, 'sheets' => max(1, (int) ceil($total / self::EACH_PAGE))];
    }

    protected function getHeaderActions(): array
    {
        $there = fn (): bool => $this->items() !== null;

        return [
            self::withReason(Action::make('write')->label('Add')->icon('heroicon-o-plus')->visible($there)->fillForm(fn (array $arguments): array => ($arguments['item'] ?? []) + ['type' => $this->type, 'unit' => 'pcs', 'level' => 'banned', 'popular' => false, 'hidden' => false]),
                fn (array $data) => $this->change('catalog/save', array_filter(array_diff_key($data, ['reason' => 1]), fn ($v): bool => $v !== null && $v !== ''), $data['reason'], $data['name_en'], 'Saved'), $this->fields())->modalWidth('3xl')->modalHeading('An item of the list')
                ->modalDescription('Shops that took a product before keep their own name. A warning reaches every shop within minutes, and what matches can no longer be sold there.'),
            Action::make('export')->label('Take out as CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')->visible($there)->action(function () {
                $file = $this->ask('catalog/export', ['type' => $this->type]);

                return $file === null ? null : response()->streamDownload(fn () => print ($file['csv']), $file['name'], ['Content-Type' => 'text/csv; charset=UTF-8']);
            }),
            self::withReason(Action::make('import')->label('Bring in a CSV')->icon('heroicon-o-arrow-up-tray')->color('gray')->visible($there)->modalDescription('The columns are those of the file you take out; Excel can save it as "CSV UTF-8". A line with a known key changes that item, any other line adds one. If one line is wrong, nothing is changed.'),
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
                    ->getSearchResultsUsing(fn (string $search): array => array_column(array_filter($this->ask('catalog', ['type' => $this->type, 'search' => $search, 'per_page' => 30])['items'] ?? [], fn (array $i): bool => ! $i['hidden']), 'name_en', 'key'))
                    ->getOptionLabelUsing(fn (?string $value): ?string => $value),
            ]);
    }

    public function acceptAction(): Action
    {
        return self::withReason(Action::make('accept')->label('Add for everybody')->size('sm')->fillForm(fn (array $arguments): array => ['name_bn' => $arguments['name_bn'], 'name_en' => $arguments['name_en'], 'grp' => isset(self::GROUPS[$arguments['grp']]) ? $arguments['grp'] : null]),
            fn (array $arguments, array $data) => $this->change('catalog/decide', ['id' => (int) $arguments['id'], 'yes' => true, 'name_bn' => $data['name_bn'], 'name_en' => $data['name_en'], 'grp' => $data['grp']], $data['reason'], $data['name_en'], 'Added'), [
                TextInput::make('name_bn')->label('In Bangla')->required()->maxLength(160), TextInput::make('name_en')->label('In English')->required()->maxLength(160), Select::make('grp')->label('Kind')->options(self::GROUPS)->required(),
            ]);
    }

    public function declineAction(): Action
    {
        return self::withReason(Action::make('decline')->label('No')->color('gray')->size('sm')->modalDescription('The shop that wrote it keeps it.'),
            fn (array $arguments, array $data) => $this->change('catalog/decide', ['id' => (int) $arguments['id'], 'yes' => false], $data['reason'], $arguments['name_en'], 'Not added'));
    }

    /** @return list<Component> */
    private function fields(): array
    {
        $warn = fn (Get $get): bool => $get('type') === 'warn';
        $product = fn (Get $get): bool => $get('type') !== 'warn';

        return [Grid::make(3)->schema([
            Hidden::make('key'),
            Select::make('type')->options(['product' => 'Product', 'warn' => 'Warning'])->required()->live()->selectablePlaceholder(false)->disabled(fn (Get $get): bool => filled($get('key')))->dehydrated(),
            TextInput::make('brand')->label('Brand')->maxLength(60),
            Select::make('grp')->label('Kind')->options(self::GROUPS)->required($product)->visible($product),
            Select::make('level')->label('What the notice says')->options(['banned' => 'Banned', 'warned' => 'Warned'])->required($warn)->visible($warn),
            TextInput::make('name_bn')->label('In Bangla')->required()->maxLength(160), TextInput::make('name_en')->label('In English')->required()->maxLength(160),
            TextInput::make('aka')->label('Other names')->maxLength(300)->helperText('With a comma between them. The search finds them too.'),
            TextInput::make('sizes')->label('Sizes')->maxLength(200)->placeholder('50 g, 100 g')->visible($product),
            Select::make('unit')->label('Counted in')->options(['pcs' => 'Pieces', 'ml' => 'Millilitres'])->selectablePlaceholder(false)->visible($product),
            TextInput::make('agency')->label('Agency')->maxLength(60)->placeholder('BSTI')->required($warn)->visible($warn),
            DatePicker::make('on')->label('Day of the notice')->format('Y-m-d')->maxDate(now())->required($warn)->visible($warn),
            TextInput::make('link')->label('Address of the notice')->url()->maxLength(500)->required($warn)->visible($warn),
            TextInput::make('lots')->label('Lots')->maxLength(200)->helperText('Empty: all of them.')->visible($warn),
            TextInput::make('sort')->label('Place in the list')->integer()->minValue(0)->maxValue(1000000),
            Toggle::make('popular')->label('Often sold')->visible($product), Toggle::make('hidden')->label('Hidden'),
        ])];
    }

    /** @param array<string, mixed> $data @param array<string, mixed>|null $details */
    private function change(string $path, array $data, string $reason, ?string $subject, string $done, ?array $details = null): void
    {
        $this->tell($path, $data, $reason, $subject, $done, $details);
        $this->answer = null;                          // drawn again with the new state
    }
}
