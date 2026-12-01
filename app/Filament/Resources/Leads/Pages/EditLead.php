<?php

namespace App\Filament\Resources\Leads\Pages;

use App\Filament\Resources\Leads\LeadResource;
use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Lead;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLead extends EditRecord
{
    protected static string $resource = LeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('log')->label('Log a call or note')->icon('heroicon-o-pencil-square')->color('gray')
                ->schema(LeadResource::logFields())
                ->action(function (array $data) {
                    LeadResource::saveLog($this->record, $data);
                    $this->refreshFormData(['status', 'next_action', 'next_action_at']);
                }),
            Action::make('quote')->label('Make a quotation')->icon('heroicon-o-document-text')
                ->url(fn (Lead $record) => QuoteResource::getUrl('create', ['lead' => $record->id])),
            DeleteAction::make(),
        ];
    }
}
