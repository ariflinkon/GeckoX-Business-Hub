<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Lead;
use Filament\Resources\Pages\CreateRecord;

class CreateQuote extends CreateRecord
{
    protected static string $resource = QuoteResource::class;

    protected function afterFill(): void
    {
        // "Make a quotation" on a lead opens this page with ?lead=ID.
        if ($lead = Lead::find(request()->integer('lead'))) {
            $locale = $lead->locale === 'en' ? 'en' : 'bn';
            $this->form->fill(array_merge($this->form->getRawState(), [
                'lead_id' => $lead->id, 'customer_name' => $lead->name, 'email' => $lead->email, 'phone' => $lead->phone,
                'company' => $lead->company, 'title' => $lead->service_interest, 'locale' => $locale,
                'terms' => t(setting('payment.quote_terms'), $locale),
            ]));
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['created_by' => auth()->id()];
    }

    protected function afterCreate(): void
    {
        if ($lead = $this->record->lead) {
            $lead->activities()->create(['type' => 'quote', 'body' => 'Quotation '.$this->record->number.' drafted ('.money($this->record->total).')', 'user_id' => auth()->id(), 'created_at' => now()]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
