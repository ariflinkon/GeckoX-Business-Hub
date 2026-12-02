<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Support\HasSpreadsheets;
use App\Models\Lead;
use App\Support\Sheets\Datasets;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->spreadsheetActions(),
            Action::make('board')->label('Pipeline board')->icon('heroicon-o-view-columns')->color('gray')->url(LeadResource::getUrl('board')),
            CreateAction::make()->label('Add lead'),
        ];
    }

    public function getTabs(): array
    {
        $due = Lead::query()->followUpDue()->count();

        return [
            'open' => Tab::make('Open')->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', Lead::OPEN))->badge(Lead::query()->open()->count()),
            'due' => Tab::make('Follow up today')->modifyQueryUsing(fn (Builder $query) => Lead::dueFilter($query)->reorder('next_action_at'))
                ->badge($due ?: null)->badgeColor('danger'),
            'new' => Tab::make('New')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'new')),
            'won' => Tab::make('Won')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'won')),
            'lost' => Tab::make('Lost')->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'lost')),
            'all' => Tab::make('All'),
        ];
    }

    protected function sheetDatasets(): array
    {
        return ['main' => new Datasets\Leads];
    }
}
