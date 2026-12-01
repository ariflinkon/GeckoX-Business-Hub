<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBroadcast extends EditRecord
{
    protected static string $resource = BroadcastResource::class;

    protected function getHeaderActions(): array
    {
        return [...BroadcastResource::actions(), DeleteAction::make()->visible(fn () => $this->record->editable())];
    }

    protected function getFormActions(): array
    {
        return $this->record->editable() ? parent::getFormActions() : [];
    }
}
