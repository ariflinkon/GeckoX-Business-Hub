<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Support\ChannelTabs;
use App\Filament\Support\HasSpreadsheets;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBroadcasts extends ListRecords
{
    use ChannelTabs;
    use HasSpreadsheets;

    protected static string $resource = BroadcastResource::class;

    protected function running(Builder $query): Builder
    {
        return $query->whereIn('status', ['sending', 'scheduled']);
    }

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), $this->newAction('campaign')];
    }
}
