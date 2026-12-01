<?php

namespace App\Filament\Resources\Quotes\Pages;

use App\Filament\Resources\Quotes\QuoteResource;
use App\Models\Quote;
use App\Services\Quotes;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditQuote extends EditRecord
{
    protected static string $resource = QuoteResource::class;

    public function getSubheading(): ?string
    {
        /** @var Quote $q */
        $q = $this->record;
        $bits = [Quote::STATUSES[$q->status] ?? $q->status];
        $q->sent_at && $bits[] = 'sent '.$q->sent_at->format('d M');
        $q->viewed_at && $bits[] = 'opened '.$q->viewed_at->format('d M, g:i a');
        $q->accepted_at && $bits[] = 'accepted '.$q->accepted_at->format('d M');
        $q->status === 'declined' && $bits[] = 'declined'.($q->decline_reason ? ': “'.$q->decline_reason.'”' : '');
        $q->status === 'accepted' && $bits[] = 'paid '.money($q->paid()).' of '.money($q->total);

        return implode(' · ', $bits);
    }

    protected function getHeaderActions(): array
    {
        return [
            QuoteResource::sendAction()->before(fn () => $this->save(false, false)),
            Action::make('open')->label('Customer page')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')->url(fn (Quote $record) => $record->url(), true),
            ActionGroup::make([
                QuoteResource::whatsappAction(),
                QuoteResource::copyAction(),
                Action::make('accepted')->label('Mark as accepted')->icon('heroicon-o-check-circle')
                    ->visible(fn (Quote $r) => in_array($r->status, ['draft', 'sent', 'viewed', 'expired'], true))
                    ->requiresConfirmation()->modalDescription('Use this when the customer agreed by phone or in person. They can then pay from the link.')
                    ->action(function (Quote $record, Quotes $quotes) {
                        $quotes->accept($record);
                        Notification::make()->title('Marked as accepted')->success()->send();
                        $this->redirect(QuoteResource::getUrl('edit', ['record' => $record]));
                    }),
                DeleteAction::make(),
            ])->icon('heroicon-m-ellipsis-vertical')->button()->color('gray')->label('More'),
        ];
    }
}
