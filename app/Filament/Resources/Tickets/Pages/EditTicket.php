<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Models\Ticket;
use App\Services\Support;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    public function getTitle(): string
    {
        return $this->record->subject;
    }

    public function getSubheading(): ?string
    {
        $u = $this->record->user;

        return $this->record->number.' · '.$u?->name.' · '.$u?->email.($u?->phone ? ' · '.$u->phone : '');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reply')->label('Reply')->icon('heroicon-o-chat-bubble-left-right')->modalWidth('2xl')
                ->schema([
                    Textarea::make('body')->label('Your reply')->rows(8)->required()->maxLength(8000)
                        ->helperText('The customer gets it by e-mail and in their account.'),
                    FileUpload::make('file')->label('Attach a file (optional)')->disk('local')->directory('tickets/staff')->maxSize(Support::MAX_KB)
                        ->storeFileNamesIn('file_name'),
                    Toggle::make('close')->label('This solves it: close the request'),
                ])
                ->action(function (array $data, Support $support) {
                    /** @var Ticket $ticket */
                    $ticket = $this->record;
                    $support->add($ticket, auth()->user(), $data['body'], true, $data['file'] ?? null, $data['file_name'] ?? null);
                    if (! empty($data['close'])) {
                        $support->close($ticket);
                    }
                    $ticket->assigned_to ??= auth()->id();
                    $ticket->save();
                    Notification::make()->title('Reply sent to '.$ticket->user->email)->success()->send();
                    $this->redirect(TicketResource::getUrl('edit', ['record' => $ticket]));
                }),
            Action::make('portal')->label('Customer\'s licenses')->icon('heroicon-o-key')->color('gray')
                ->url(fn (Ticket $record) => admin_url('licenses?tableSearch='.urlencode((string) $record->user?->email))),
        ];
    }
}
