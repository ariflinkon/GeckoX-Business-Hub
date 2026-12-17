<?php

namespace App\Filament\Resources\Trials\Pages;

use App\Filament\Pages\TrialPaidReports;
use App\Filament\Resources\Trials\TrialResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListTrials extends ListRecords
{
    protected static string $resource = TrialResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('report')->label('Trial & paid report')->icon('heroicon-o-chart-bar')->color('gray')->url(TrialPaidReports::getUrl()),
            Action::make('server')->label('Open license server')->icon('heroicon-o-arrow-top-right-on-square')
                ->url(fn () => route('license-server'), shouldOpenInNewTab: true),
        ];
    }
}
