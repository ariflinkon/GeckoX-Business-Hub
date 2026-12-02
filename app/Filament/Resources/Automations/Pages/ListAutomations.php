<?php

namespace App\Filament\Resources\Automations\Pages;

use App\Filament\Resources\Automations\AutomationResource;
use App\Filament\Support\ChannelTabs;
use App\Filament\Support\HasSpreadsheets;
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
        return [$this->spreadsheetActions(), $this->newAction('automation')];
    }
}
