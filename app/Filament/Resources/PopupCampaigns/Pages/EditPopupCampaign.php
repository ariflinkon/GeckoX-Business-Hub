<?php

namespace App\Filament\Resources\PopupCampaigns\Pages;

use App\Filament\Resources\PopupCampaigns\PopupCampaignResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPopupCampaign extends EditRecord
{
    protected static string $resource = PopupCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
