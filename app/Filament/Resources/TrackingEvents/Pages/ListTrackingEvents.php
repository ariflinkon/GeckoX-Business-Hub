<?php

namespace App\Filament\Resources\TrackingEvents\Pages;

use App\Filament\Pages\Settings\TrackingSettings;
use App\Filament\Resources\TrackingEvents\TrackingEventResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListTrackingEvents extends ListRecords
{
    protected static string $resource = TrackingEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settings')->label('Pixel settings')->icon('heroicon-o-cog-6-tooth')->color('gray')->url(TrackingSettings::getUrl()),
        ];
    }
}
