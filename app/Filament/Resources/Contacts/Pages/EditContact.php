<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use App\Services\Marketing\Contacts;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContact extends EditRecord
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        $unsub = (bool) ($this->form->getRawState()['unsubscribed'] ?? false);
        $c = $this->record;
        if ($unsub && ! $c->unsubscribed_at) {
            app(Contacts::class)->unsubscribe($c);
        } elseif (! $unsub && $c->unsubscribed_at) {
            $c->forceFill(['unsubscribed_at' => null])->save();
        }
        if ($c->email_opt_in && ! $c->opted_in_at) {
            $c->forceFill(['opted_in_at' => now()])->save();
        }
    }
}
