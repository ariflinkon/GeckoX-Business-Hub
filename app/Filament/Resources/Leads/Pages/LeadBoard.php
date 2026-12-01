<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

class LeadBoard extends Page
{
    protected static string $resource = LeadResource::class;

    protected string $view = 'filament.leads.board';

    protected static ?string $title = 'Pipeline';

    #[Url]
    public string $who = '';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')->label('List view')->icon('heroicon-o-list-bullet')->color('gray')->url(LeadResource::getUrl()),
            CreateAction::make()->label('Add lead')->url(LeadResource::getUrl('create')),
        ];
    }

    /** @return array<string, array{label:string, color:string, leads:Collection, total:float, count:int}> */
    public function getColumns(): array
    {
        $q = Lead::query()->with('assignee:id,name')
            ->when($this->who === 'mine', fn ($q) => $q->where('assigned_to', auth()->id()))
            ->where(fn ($q) => $q->open()->orWhere('closed_at', '>=', now()->subDays(30)))
            ->orderByRaw('next_action_at is null')->orderBy('next_action_at')->latest('id')
            ->limit(400)->get()->groupBy('status');

        $cols = [];
        foreach (Lead::STAGES as $stage => $label) {
            $leads = $q->get($stage, collect());
            $cols[$stage] = ['label' => $label, 'color' => Lead::stageColor($stage), 'leads' => $leads->take(60), 'count' => $leads->count(), 'total' => (float) $leads->sum('value')];
        }

        return $cols;
    }

    public function move(int $id, string $stage): void
    {
        abort_unless(array_key_exists($stage, Lead::STAGES), 422);
        $lead = Lead::findOrFail($id);
        if ($lead->status !== $stage) {
            $lead->update(['status' => $stage]);
            Notification::make()->title($lead->name.' → '.Lead::STAGES[$stage])->success()->send();
        }
    }
}
