<?php

namespace App\Filament\Resources\CloudProjects\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/** Tender Match Engine: matches a customer called wrong, with the reasoning. The customer's own figures are never sent here. */
class TenderReports extends ProjectPage implements HasTable
{
    use InteractsWithTable;

    /** The tool's own words. None of them says that a company qualifies. */
    private const LABELS = [
        'BLOCKED' => 'Cannot apply now', 'FAILS' => 'Requirement not met', 'FIXABLE' => 'Short, but it can be fixed', 'GAP_LIKELY' => 'A gap is likely', 'LIKELY' => 'Looks promising', 'MEETS' => 'Requirements met on their figures', 'NEEDS_DOC' => 'Check the document', 'REVIEW' => 'Needs checking',
        'capacity' => 'Tender capacity', 'documents' => 'Required papers', 'experience_years' => 'General experience', 'similar_contract' => 'Similar work (one contract)', 'similar_count' => 'Number of similar contracts', 'turnover' => 'Average annual turnover',
        'above' => 'Enough', 'between' => 'Within the range',
        'notice' => 'From the e-GP notice', 'plan_estimate' => 'Worked out from the plan estimate', 'security_bound' => 'Worked out from the security', 'tender_document' => 'From the tender document',
    ];

    protected static ?string $section = 'reports';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Reported matches';

    protected string $view = 'filament.pages.cloud-project.table';

    public static function label(?string $key): string
    {
        return $key === null ? '—' : self::LABELS[$key] ?? Str::ucfirst(str_replace('_', ' ', $key));
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (array $filters, int $page): LengthAwarePaginator {
                $rows = $this->data('matches', ['page' => $page] + (($filters['show']['value'] ?? null) === 'all' ? ['all' => true] : []))['rows'] ?? ['data' => [], 'total' => 0, 'per_page' => 30];

                return new LengthAwarePaginator(collect($rows['data'])->keyBy('id'), $rows['total'], $rows['per_page'], $page);
            })
            ->paginated([30])->defaultPaginationPageOption(30)
            ->columns([
                TextColumn::make('company')->weight('medium'),
                TextColumn::make('tender')->wrap(),
                TextColumn::make('score')->label('Match')->numeric(),
                TextColumn::make('verdict')->label('Result')->formatStateUsing(fn (string $state) => self::label($state)),
                TextColumn::make('report_note')->label('What the customer wrote')->wrap()->placeholder('—'),
            ])
            ->filters([SelectFilter::make('show')->options(['all' => 'All matches'])->placeholder('Only open reports')])
            ->recordActions([
                Action::make('details')->icon('heroicon-o-eye')->modalHeading(fn (array $record) => $record['tender'])->modalWidth('4xl')->modalSubmitAction(false)->modalCancelActionLabel('Close')
                    ->modalContent(fn (array $record) => view('filament.pages.cloud-project.tender.match', ['one' => $this->data('match', ['match' => $record['id']]), 'problem' => $this->problem])),
                self::withReason(Action::make('close')->label('Close the report')->icon('heroicon-o-check')->visible(fn () => ($this->getTableFilterState('show')['value'] ?? null) !== 'all'),
                    fn (array $record, array $data) => $this->tell('matches/close', ['match' => $record['id']], $data['reason'], $record['company'], 'Report closed')),
            ])
            ->emptyStateHeading(fn () => $this->problem === null ? 'No open reports' : 'Nothing to show')
            ->emptyStateDescription(fn () => $this->problem);
    }
}
