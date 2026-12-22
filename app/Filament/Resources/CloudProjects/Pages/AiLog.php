<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use App\Services\OnlineTools;
use App\Support\Sheets\Sheet;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;

class AiLog extends ProjectPage implements HasTable
{
    use InteractsWithTable;

    private const RESULTS = ['done' => 'Done', 'failed' => 'Failed', 'running' => 'Running', 'waiting' => 'Waiting', 'budget' => 'Stopped by the budget'];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationLabel = 'AI log';

    /** Only for a tool that keeps an AI log. */
    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters) && OnlineTools::answers(($parameters['record'] ?? null)?->license_product_code, 'ai-log');
    }

    /** @var array<string, mixed>|null */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    /** @var ?string */
    #[Url(as: 'search')]
    public $tableSearch = '';

    protected string $view = 'filament.pages.cloud-project.table';

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, array $filters, int $page, int $recordsPerPage): LengthAwarePaginator {
                $found = $this->ask('ai-runs', $this->filter($search, $filters) + ['page' => $page, 'per_page' => $recordsPerPage]);

                return new LengthAwarePaginator(collect($found['items'] ?? [])->keyBy('id'), $found['total'] ?? 0, $recordsPerPage, $page);
            })
            ->searchable()
            ->searchPlaceholder('Company')
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('d M Y, H:i', 'Asia/Dhaka'),
                TextColumn::make('company')->weight('medium'),
                TextColumn::make('step')->formatStateUsing(fn (string $state) => self::STEPS[$state] ?? $state)->description(fn (array $record) => trim($record['provider'].' '.$record['model']) ?: null),
                TextColumn::make('status')->label('Result')->badge()->formatStateUsing(fn (string $state) => self::RESULTS[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'done' => 'success', 'failed' => 'danger', 'budget' => 'warning', default => 'info'
                    })
                    ->description(fn (array $record) => $record['error_code']),
                TextColumn::make('attempts')->label('Tries')->numeric(),
                TextColumn::make('tokens')->label('Tokens in / out')->state(fn (array $record) => number_format((int) $record['input_tokens']).' / '.number_format((int) $record['output_tokens'])),
                TextColumn::make('audio_seconds')->label('Audio s')->numeric(decimalPlaces: 0),
                TextColumn::make('latency_ms')->label('Took s')->formatStateUsing(fn ($state) => number_format($state / 1000, 1))->placeholder('—'),
                TextColumn::make('cost_usd')->label('Cost')->formatStateUsing(fn ($state) => '$'.number_format((float) $state, 4)),
            ])
            ->filters([
                SelectFilter::make('status')->label('Result')->options(self::RESULTS),
                SelectFilter::make('step')->options(self::STEPS),
            ])
            ->recordActions([
                self::withReason(Action::make('retry')->label('Try again')->icon('heroicon-o-arrow-path')->visible(fn (array $record) => $record['status'] === 'failed'),
                    fn (array $record, array $data) => $this->tell('ai-runs/retry', ['run' => $record['id']], $data['reason'], $record['company'].', '.$record['step'], 'It will run again in a moment')),
            ])
            ->emptyStateHeading(fn () => $this->problem === null ? 'No AI work here' : 'Nothing to show')
            ->emptyStateDescription(fn () => $this->problem);
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')->action(function () {
            $filter = $this->filter($this->tableSearch, $this->tableFilters ?? []);
            $first = $this->ask('ai-runs', $filter + ['page' => 1, 'per_page' => 100]);
            if ($first === null) {
                Notification::make()->title('Nothing exported')->body($this->problem)->danger()->send();

                return null;
            }

            return Sheet::download($this->code().'-ai', 'csv', ['Time (UTC)', 'Company', 'Step', 'Provider', 'Model', 'Result', 'Error', 'Tries', 'Input tokens', 'Output tokens', 'Audio seconds', 'Milliseconds', 'Cost USD'], function () use ($filter, $first) {
                for ($page = 1, $found = $first; $found !== null && $found['items'] !== [] && $page <= Sheet::MAX_ROWS / 100; $page++) {
                    foreach ($found['items'] as $r) {
                        yield [$r['created_at'], $r['company'], $r['step'], $r['provider'], $r['model'], $r['status'], $r['error_code'], $r['attempts'], $r['input_tokens'], $r['output_tokens'], $r['audio_seconds'], $r['latency_ms'], $r['cost_usd']];
                    }
                    $found = $page * 100 < $found['total'] ? $this->ask('ai-runs', $filter + ['page' => $page + 1, 'per_page' => 100]) : null;
                    if ($this->problem !== null) {
                        // Never a short file that looks complete.
                        yield ['INCOMPLETE: '.$this->problem];
                    }
                }
            });
        })];
    }

    /** @return array{search: ?string, status: ?string, step: ?string} */
    protected function filter(?string $search, array $filters): array
    {
        return ['search' => $search ?: null, 'status' => ($filters['status']['value'] ?? null) ?: null, 'step' => ($filters['step']['value'] ?? null) ?: null];
    }
}
