<?php

namespace App\Filament\Resources\Software\Pages;

use App\Filament\Resources\Licenses\LicenseResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\License;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;

class Customers extends ProjectPage implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Customers';

    protected string $view = 'filament.pages.software.customers';

    /** @var array<string, mixed>|null */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    /** @var ?string */
    #[Url(as: 'search')]
    public $tableSearch = '';

    /** The logs of one customer who allowed support to look, while this page is open. @var array{name: string, items?: list<array<string, mixed>>, parts?: list<array<string, mixed>>}|null */
    #[Locked]
    public ?array $support = null;

    /** What a tool without AI counts for each customer. @return array<string, string> */
    protected function counted(): array
    {
        return match (config("tools.{$this->code()}.settings_form")) {
            'rent' => ['units' => 'Units'], 'jewel' => ['items' => 'Pieces', 'staff' => 'Staff', 'branches' => 'Branches'], 'diagnostic' => ['bills' => 'Bills this month'], 'farm' => ['birds' => 'Birds', 'cattle' => 'Cattle', 'farms' => 'Farms'], 'gari' => ['vehicles' => 'Vehicles', 'drivers' => 'Drivers'], 'dorji' => ['orders' => 'Orders this month', 'staff' => 'Staff', 'branches' => 'Branches'], 'gadget' => ['devices' => 'Devices', 'branches' => 'Branches'], 'garage' => ['users' => 'People', 'devices' => 'Devices', 'branches' => 'Branches'], 'cosmetics' => ['users' => 'People', 'devices' => 'Devices', 'branches' => 'Branches'], 'agri' => ['users' => 'People', 'devices' => 'Devices', 'branches' => 'Shops and godowns'], 'mill' => ['users' => 'People', 'devices' => 'Devices', 'branches' => 'Mills and godowns'], 'academy' => ['students' => 'Students', 'users' => 'Teachers and staff', 'branches' => 'Branches'], 'resto' => ['users' => 'People', 'devices' => 'Devices', 'branches' => 'Branches'], default => [],
        };
    }

    public function table(Table $table): Table
    {
        if ($this->answers('companies')) {
            return $this->companies($table);
        }
        if (! $this->answers('customers')) {
            return $this->licenses($table);
        }

        return $table
            ->records(function (?string $search, array $filters, int $page, int $recordsPerPage): LengthAwarePaginator {
                $found = $this->ask('customers', ['search' => $search ?: null, 'state' => $filters['state']['value'] ?? null, 'page' => $page, 'per_page' => $recordsPerPage]);

                return new LengthAwarePaginator(collect(self::withEmails($found['items'] ?? []))->keyBy('id'), $found['total'] ?? 0, $recordsPerPage, $page);
            })
            ->searchable()
            ->searchPlaceholder('Company, owner or e-mail')
            ->columns([
                TextColumn::make('name')->label('Company')->weight('medium')->description(fn (array $record) => $record['owner']['name'].', '.$record['owner']['email']),
                TextColumn::make('state')->badge()->formatStateUsing(fn (string $state) => self::STATES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'active' => 'success', 'trial' => 'info', 'grace' => 'warning', 'suspended' => 'danger', default => 'gray'
                    })
                    ->description(fn (array $record) => $record['delete_requested_at'] ? 'Asked to be deleted' : $record['suspended_reason']),
                TextColumn::make('plan_name')->label('Plan')->placeholder('None'),
                TextColumn::make('ends_at')->label('Ends')->date('d M Y', 'Asia/Dhaka')->placeholder('—'),
                TextColumn::make('ai')->label('AI logs')->state(fn (array $record) => self::usage($record['usage']['ai_logs']))->color(fn (array $record) => self::tone($record['usage']['ai_logs']))->visible(fn () => $this->answers('ai-log')),
                TextColumn::make('voice')->label('Voice min')->state(fn (array $record) => self::usage($record['usage']['voice_minutes']))->color(fn (array $record) => self::tone($record['usage']['voice_minutes']))->visible(fn () => $this->answers('ai-log')),
                ...array_map(fn (string $what, string $label) => TextColumn::make($what)->label($label)->state(fn (array $record) => self::usage($record['usage'][$what]))->color(fn (array $record) => self::tone($record['usage'][$what])),
                    array_keys($this->counted()), $this->counted()),
                TextColumn::make('storage')->label('Storage MB')->state(fn (array $record) => self::usage($record['usage']['storage_mb']))->color(fn (array $record) => self::tone($record['usage']['storage_mb'])),
                TextColumn::make('last_active_at')->label('Last active')->since()->placeholder('Never'),
            ])
            ->filters([SelectFilter::make('state')->options(self::STATES)])
            ->recordActions([
                Action::make('details')->icon('heroicon-o-eye')->modalHeading(fn (array $record) => $record['name'])->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->modalContent(fn (array $record) => view('filament.pages.software.customer', ['one' => ($one = $this->ask('customer', ['company' => $record['id']])) === null ? null : self::withEmails([$one])[0], 'problem' => $this->problem])),
                ActionGroup::make([
                    self::withReason(Action::make('recheck')->label('Ask for the plan again')->icon('heroicon-o-arrow-path'),
                        fn (array $record, array $data) => $this->tell('customer/recheck', ['company' => $record['id']], $data['reason'], $record['name'], 'The plan was read again')),
                    self::withReason(Action::make('extra')->label('Give extra quota')->icon('heroicon-o-plus-circle')->visible(fn () => $this->answers('ai-log'))->modalDescription('Only for the current month, or for the rest of a trial.'),
                        fn (array $record, array $data) => $this->tell('customer/extra', ['company' => $record['id'], 'feature' => $data['feature'], 'amount' => (int) $data['amount'] * ($data['feature'] === 'voice_seconds' ? 60 : 1)], $data['reason'], $record['name'], 'Extra quota given'), [
                            Radio::make('feature')->label('What')->options(['ai_logs' => 'AI logs', 'voice_seconds' => 'Voice minutes'])->default('ai_logs')->required(),
                            TextInput::make('amount')->label('How many more')->integer()->minValue(1)->maxValue(1000)->required(),
                        ]),
                    self::withReason(Action::make('release')->label('Release a device')->icon('heroicon-o-device-phone-mobile')->visible(fn () => $this->answers('ai-log'))->modalDescription('The app on it is signed out and its place becomes free.'),
                        fn (array $record, array $data) => $this->tell('customer/release-device', ['company' => $record['id'], 'device' => $data['device']], $data['reason'], $record['name'], 'Device released'), [
                            Radio::make('device')->required()->options(fn (?array $record) => $record === null ? [] : collect($this->ask('customer', ['company' => $record['id']])['devices'] ?? [])
                                ->mapWithKeys(fn (array $one) => [$one['id'] => $one['name'].' ('.$one['platform'].'), '.$one['user']['name']])->all())
                                ->helperText(fn (Radio $component) => $component->getOptions() === [] ? 'This customer has no signed-in device.' : null),
                        ]),
                    self::withReason(Action::make('suspend')->label('Suspend')->icon('heroicon-o-no-symbol')->color('danger')->visible(fn (array $record) => $record['state'] !== 'suspended')
                        ->modalDescription('Nobody in this company can record or change anything. They can still read and download.'),
                        fn (array $record, array $data) => $this->tell('customer/suspend', ['company' => $record['id'], 'suspend' => true], $data['reason'], $record['name'], 'Customer suspended')),
                    self::withReason(Action::make('restore')->label('Restore')->icon('heroicon-o-check-circle')->color('success')->visible(fn (array $record) => $record['suspended_reason'] !== null),
                        fn (array $record, array $data) => $this->tell('customer/suspend', ['company' => $record['id'], 'suspend' => false], $data['reason'], $record['name'], 'Customer restored')),
                    self::withReason(Action::make('logs')->label(in_array(config("tools.{$this->code()}.settings_form"), ['diagnostic', 'farm'], true) ? 'Look for support' : 'Read their logs')->icon('heroicon-o-lifebuoy')->visible(fn (array $record) => ($record['support_until'] ?? null) !== null)
                        ->modalDescription('This customer lets support look for a limited time. That you looked is written down.'),
                        fn (array $record, array $data) => $this->openLogs($record, $data['reason'])),
                    Action::make('license')->label('Open the license')->icon('heroicon-o-key')->visible(fn (array $record) => $record['license'] !== null)->url(fn (array $record) => LicenseResource::getUrl('index', ['search' => $record['license']])),
                    Action::make('account')->label('Open the account')->icon('heroicon-o-user')->visible(fn (array $record) => User::whereKey($record['owner']['geckox_id'])->exists())->url(fn (array $record) => UserResource::getUrl('edit', ['record' => $record['owner']['geckox_id']])),
                ]),
            ])
            ->emptyStateHeading(fn () => $this->problem === null ? 'No customers here' : 'Nothing to show')
            ->emptyStateDescription(fn () => $this->problem);
    }

    /**
     * A tool that keeps no e-mail addresses leaves them out. They are on the account here.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    protected static function withEmails(array $items): array
    {
        $without = array_filter($items, fn (array $one): bool => ! isset($one['owner']['email']));
        $emails = $without === [] ? collect() : User::whereIn('id', array_filter(array_map(fn (array $one) => $one['owner']['geckox_id'] ?? null, $without)))->pluck('email', 'id');

        return array_map(function (array $one) use ($emails): array {
            $one['owner']['email'] ??= $emails[$one['owner']['geckox_id'] ?? 0] ?? 'no account here';

            return $one;
        }, $items);
    }

    /** Tender Match Engine: the companies in the app. */
    protected function companies(Table $table): Table
    {
        return $table
            ->records(function (?string $search, int $page): LengthAwarePaginator {
                $rows = $this->data('customers', ['q' => $search ?? '', 'page' => $page])['rows'] ?? ['data' => [], 'total' => 0, 'per_page' => 30];

                return new LengthAwarePaginator(collect($rows['data'])->keyBy('id'), $rows['total'], $rows['per_page'], $page);
            })
            ->paginated([30])->defaultPaginationPageOption(30)
            ->searchable()
            ->searchPlaceholder('Company, e-mail or phone')
            ->columns([
                TextColumn::make('name')->label('Company')->weight('medium'),
                TextColumn::make('state')->badge()->state(fn (array $record) => match (true) {
                    $record['suspended'] => 'Suspended', $record['ends_at'] === null || now()->gt($record['ends_at']) => 'Ended', (bool) $record['trial'] => 'Trial', default => 'Active'
                })->color(fn (string $state) => ['Suspended' => 'danger', 'Active' => 'success', 'Trial' => 'info'][$state] ?? 'gray'),
                TextColumn::make('plan')->placeholder('None'),
                TextColumn::make('ends_at')->label('Ends')->date('d M Y', 'Asia/Dhaka')->placeholder('—'),
                TextColumn::make('users_count')->label('People')->numeric(),
            ])
            ->recordActions([
                Action::make('details')->icon('heroicon-o-eye')->modalHeading(fn (array $record) => $record['name'])->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->modalContent(fn (array $record) => view('filament.pages.software.tender.company', ['one' => $this->data('customer', ['company' => $record['id']]), 'problem' => $this->problem])),
                ActionGroup::make([
                    self::withReason(Action::make('recheck')->label('Check the package again')->icon('heroicon-o-arrow-path'),
                        fn (array $record, array $data) => $this->tell('customer/refresh', ['company' => $record['id']], $data['reason'], $record['name'], 'The package was read again')),
                    self::withReason(Action::make('suspend')->icon('heroicon-o-no-symbol')->color('danger')->visible(fn (array $record) => ! $record['suspended'])->modalDescription('Nobody in this company can use the app until you restore it.'),
                        fn (array $record, array $data) => $this->tell('customer/suspend', ['company' => $record['id']], $data['reason'], $record['name'], 'Company suspended')),
                    self::withReason(Action::make('restore')->icon('heroicon-o-check-circle')->color('success')->visible(fn (array $record) => $record['suspended']),
                        fn (array $record, array $data) => $this->tell('customer/suspend', ['company' => $record['id']], $data['reason'], $record['name'], 'Company restored')),
                ]),
            ])
            ->emptyStateHeading(fn () => $this->problem === null ? 'No companies here' : 'Nothing to show')
            ->emptyStateDescription(fn () => $this->problem);
    }

    /** A project whose tool does not list its customers here: everyone with a license or a trial of it. */
    protected function licenses(Table $table): Table
    {
        return LicenseResource::table($table)
            ->query(fn () => License::query()->where('product_code', $this->code())->with('user'))
            ->filters([
                SelectFilter::make('status')->options(['active' => 'Active', 'suspended' => 'Suspended', 'revoked' => 'Revoked', 'expired' => 'Expired']),
                SelectFilter::make('type')->options(['trial' => 'Trial', 'subscription' => 'Subscription', 'term' => 'Fixed period', 'lifetime' => 'Lifetime']),
            ])
            ->emptyStateHeading('No customers yet')
            ->emptyStateDescription('Everyone who buys or tries this product is listed here.');
    }

    protected function getViewData(): array
    {
        return ['support' => $this->support];
    }

    public function closeLogs(): void
    {
        $this->support = null;
    }

    /** @param array<string, mixed> $record */
    protected function openLogs(array $record, string $reason): void
    {
        $answer = $this->tell('customer/logs', ['company' => $record['id']], $reason, $record['name'], 'Opened');
        if (isset($answer['parts'])) {
            $this->support = ['name' => $record['name'], 'parts' => $answer['parts']] + (config("tools.{$this->code()}.settings_form") === 'farm' ? ['about' => 'Shown because the owner allowed it for 24 hours. Money, prices, names of buyers and phone numbers are not sent.'] : []);

            return;
        }
        $this->support = $answer === null ? null : ['name' => $record['name'], 'items' => array_map(fn (array $log): array => [
            'title' => $log['project']['code'].'-'.str_pad((string) $log['number'], 3, '0', STR_PAD_LEFT).', '.$log['date'], 'status' => $log['status'], 'problem' => $log['problem'], 'summary' => $log['summary_bn'] ?? $log['summary_en'],
            'note' => $log['capture_notes'], 'heard' => array_values(array_filter(array_column($log['voice_notes'], 'transcript'))),
        ], $answer['items'])];
    }

    /** @param array{warn: bool, full: bool} $line */
    protected static function tone(array $line): ?string
    {
        return $line['full'] ? 'danger' : ($line['warn'] ? 'warning' : null);
    }
}
