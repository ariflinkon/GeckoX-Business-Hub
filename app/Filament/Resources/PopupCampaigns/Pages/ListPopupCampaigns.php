<?php

namespace App\Filament\Resources\PopupCampaigns\Pages;

use App\Filament\Resources\PopupCampaigns\PopupCampaignResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPopupCampaigns extends ListRecords
{
    protected static string $resource = PopupCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
