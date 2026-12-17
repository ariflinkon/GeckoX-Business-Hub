<?php

namespace App\Filament\Resources\Automations\Pages;

use App\Filament\Resources\Automations\AutomationResource;
use App\Filament\Support\ChannelTabs;
use App\Filament\Support\HasSpreadsheets;
use App\Models\Automation;
use App\Services\Mail\EmailTemplateLibrary;
use App\Services\Marketing\Campaigns;
use App\Services\Templates\TemplateCatalog;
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

    /**
     * The ready-made automation matrix (payment confirmation, renewal reminders, trials, onboarding, reviews, follow-ups)
     * for the chosen channels, each with its template from Outreach → Templates, created switched off.
     */
    protected function presetsAction(): Action
    {
        return Action::make('presets')->label('Add ready-made')->icon('heroicon-o-sparkles')->color('gray')
            ->modalHeading('Add the ready-made automations')
            ->modalDescription('Adds the automations below for the channels you pick, each with its template from Outreach → Templates, switched off. Missing ones only: nothing you made is changed. Check the texts, then switch on the ones you want.')
            ->schema([
                CheckboxList::make('channels')->label('Channels')->columns(3)->required()
                    ->options(Campaigns::CHANNELS)->default([(string) ($this->activeTab && $this->activeTab !== 'all' ? $this->activeTab : 'email')]),
                CheckboxList::make('presets')->label('Automations')->columns(2)->required()
                    ->options(collect(Automation::PRESETS)->mapWithKeys(fn ($p, $i) => [$i => $p['name']])->all())
                    ->default(array_keys(Automation::PRESETS)),
            ])
            ->action(function (array $data) {
                $n = 0;
                foreach ($data['channels'] as $channel) {
                    foreach ($data['presets'] as $i) {
                        $p = Automation::PRESETS[(int) $i] ?? null;
                        if (! $p || ! in_array($channel, $p['channels'] ?? array_keys(Campaigns::CHANNELS), true)
                            || ! isset(TemplateCatalog::library($channel)[$p['template']])
                            || Automation::where('channel', $channel)->where('trigger', $p['trigger'])->where('delay_days', $p['delay_days'])->where('template', $p['template'])->exists()) {
                            continue;
                        }
                        $email = $channel === 'email';
                        Automation::create([
                            'name' => $p['name'].($email ? '' : ' ('.Campaigns::CHANNELS[$channel].')'), 'trigger' => $p['trigger'], 'delay_days' => $p['delay_days'],
                            'template' => $p['template'], 'channel' => $channel, 'is_active' => false,
                            'subject' => $email ? ['en' => EmailTemplateLibrary::design($p['template'], 'en')['subject'], 'bn' => EmailTemplateLibrary::design($p['template'], 'bn')['subject']] : null,
                            'body' => $email ? ['en' => '', 'bn' => ''] : null,
                        ]);
                        $n++;
                    }
                }
                Notification::make()->title($n ? "{$n} automations added, switched off" : 'They are all there already')->success()->send();
            });
    }
}
