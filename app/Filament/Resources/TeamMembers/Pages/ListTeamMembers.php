<?php

namespace App\Filament\Resources\TeamMembers\Pages;

use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Support\HasSpreadsheets;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTeamMembers extends ListRecords
{
    use HasSpreadsheets;

    protected static string $resource = TeamMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->spreadsheetActions(), CreateAction::make()];
    }
}
