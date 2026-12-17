<?php

namespace App\Filament\Resources\Automations\Pages;

use App\Filament\Resources\Automations\AutomationResource;
use App\Filament\Support\ChannelTabs;
use App\Filament\Support\HasSpreadsheets;
use App\Models\Automation;
use App\Services\Mail\EmailTemplateLibrary;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAutomations extends ListRecords
{
    use ChannelTabs;
    use HasSpreadsheets;

    protected static string $resource = AutomationResource::class;

    protected function running(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), $this->presetsAction(), $this->newAction('automation')];
    }

    /** The ready-made automation matrix (trials, renewals, onboarding, reviews, follow-ups), created switched off. */
    protected function presetsAction(): Action
    {
        return Action::make('presets')->label('Add ready-made')->icon('heroicon-o-sparkles')->color('gray')
            ->modalHeading('Add the ready-made automations')
            ->modalDescription('Adds the e-mail automations below with their designs, switched off. Missing ones only: nothing you made is changed. Check the texts, then switch on the ones you want.')
            ->schema([CheckboxList::make('presets')->hiddenLabel()->columns(2)->required()
                ->options(collect(Automation::PRESETS)->mapWithKeys(fn ($p, $i) => [$i => $p['name']])->all())
                ->default(array_keys(Automation::PRESETS))])
            ->action(function (array $data) {
                $n = 0;
                foreach ($data['presets'] as $i) {
                    $p = Automation::PRESETS[(int) $i] ?? null;
                    if (! $p || Automation::where('trigger', $p['trigger'])->where('delay_days', $p['delay_days'])->where('email_template', $p['email_template'])->exists()) {
                        continue;
                    }
                    Automation::create($p + [
                        'channel' => 'email', 'is_active' => false,
                        'subject' => ['en' => EmailTemplateLibrary::design($p['email_template'], 'en')['subject'], 'bn' => EmailTemplateLibrary::design($p['email_template'], 'bn')['subject']],
                        'body' => ['en' => '', 'bn' => ''],
                    ]);
                    $n++;
                }
                Notification::make()->title($n ? "{$n} automations added, switched off" : 'They are all there already')->success()->send();
            });
    }
}
