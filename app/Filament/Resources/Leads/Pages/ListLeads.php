<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLeads extends ListRecords
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('board')->label('Pipeline board')->icon('heroicon-o-view-columns')->color('gray')->url(LeadResource::getUrl('board')),
            Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => response()->streamDownload(function () {
                    $out = fopen('php://output', 'w');
                    fputcsv($out, ['name', 'phone', 'email', 'company', 'interested_in', 'stage', 'value', 'handled_by', 'next_step', 'next_step_at', 'source', 'campaign', 'came_in']);
                    Lead::with('assignee')->orderBy('id')->chunk(500, fn ($rows) => $rows->each(fn (Lead $l) => fputcsv($out, [
                        $l->name, $l->phone, $l->email, $l->company, $l->service_interest, $l->status, $l->value, $l->assignee?->name,
                        $l->next_action, $l->next_action_at?->format('Y-m-d H:i'), $l->source, $l->utm['campaign'] ?? null, $l->created_at?->format('Y-m-d'),
                    ])));
                    fclose($out);
                }, 'leads-'.now()->format('Y-m-d').'.csv')),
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
}
