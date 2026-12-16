<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use App\Services\CustomerNames;
use App\Services\Marketing\Contacts;
use App\Support\Sheets\Sheet;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListContacts extends ListRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add contact'),
            ActionGroup::make([
                Action::make('backfill')->label('Build list from existing data')->icon('heroicon-o-arrow-path')
                    ->modalDescription('Adds every account, paying customer, newsletter subscriber, enquiry and unfinished checkout that is not on the list yet. Safe to run again.')
                    ->action(fn (Contacts $contacts) => Notification::make()->title($contacts->backfill().' contacts added')->success()->send()),
                Action::make('fixNames')->label('Fix names (person vs business)')->icon('heroicon-o-identification')
                    ->modalDescription('Where the business name was saved as the person\'s name, puts the person\'s own name back (from their account or orders) and keeps the business name in its own field. Corrected customers are sent to the license server again, so its Licenses list shows the person. Safe to run again.')
                    ->action(function (CustomerNames $names) {
                        $r = $names->fix();
                        Notification::make()->title("Fixed {$r['users']} accounts and {$r['contacts']} contacts")
                            ->body($r['pushed'] || $r['failed'] ? "{$r['pushed']} sent to the license server".($r['failed'] ? ", {$r['failed']} failed (see the log)" : '').'.' : null)->success()->send();
                    }),
                Action::make('import')->label('Import contacts')->icon('heroicon-o-arrow-up-tray')
                    ->modalDescription('An Excel or CSV file with a header row: email, phone, name, company (any order; other columns are ignored). People already on the list are updated, not added twice.')
                    ->schema([
                        FileUpload::make('file')->label('Excel or CSV file')->disk('local')->directory('imports')->maxSize(5120)
                            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'])->required(),
                        TagsInput::make('tags')->label('Tag everyone in this file')->suggestions(fn () => array_values(Contact::allTags())),
                        Toggle::make('opt_in')->label('These people agreed to get offers and news')
                            ->helperText('Leave off for lists you bought or copied: sending to people who did not agree gets mailboxes blocked.'),
                    ])
                    ->action(function (array $data, Contacts $contacts) {
                        $path = Storage::disk('local')->path($data['file']);
                        try {
                            [$added, $skipped] = $this->import($path, $data['tags'] ?? [], (bool) ($data['opt_in'] ?? false), $contacts);
                        } catch (\Throwable $e) {
                            Notification::make()->title('Could not read the file')->body($e instanceof \RuntimeException ? $e->getMessage() : 'Save it as .xlsx or .csv (UTF-8) and try again.')->danger()->send();

                            return;
                        } finally {
                            Storage::disk('local')->delete($data['file']);
                        }
                        Notification::make()->title("{$added} imported, {$skipped} skipped")->success()->send();
                    }),
                Action::make('export')->label('Export contacts')->icon('heroicon-o-arrow-down-tray')
                    ->modalDescription('Downloads the contacts this list shows now, with the tab, filters and search you have set.')
                    ->schema([ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('xlsx')->inline()->required()])
                    ->modalSubmitActionLabel('Download')
                    ->action(fn (array $data) => Sheet::download('contacts', $data['format'],
                        ['name', 'company', 'phone', 'email', 'language', 'from', 'tags', 'opted_in', 'unsubscribed', 'orders', 'spent', 'last_order', 'added'],
                        function () {
                            foreach ($this->getFilteredSortedTableQuery()->lazy(500) as $c) {
                                yield [$c->name, $c->company, $c->phone, $c->email, $c->locale, implode(' | ', $c->sources ?? []), implode(' | ', $c->tags ?? []),
                                    $c->email_opt_in ? 'yes' : 'no', $c->unsubscribed_at?->toDateString(), $c->orders_count, $c->total_spent, $c->last_order_at?->toDateString(), $c->created_at?->toDateString()];
                            }
                        })),
            ])->label('More')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ];
    }

    /** @return array{0:int,1:int} */
    protected function import(string $path, array $tags, bool $optIn, Contacts $contacts): array
    {
        $added = $skipped = 0;
        $pick = fn (array $row, array $names) => collect($names)->map(fn ($n) => $row[$n] ?? null)->first(fn ($v) => filled($v));
        foreach (Sheet::read($path) as $row) {
            $c = $contacts->touch(['email' => $pick($row, ['email', 'e_mail', 'mail']), 'phone' => $pick($row, ['phone', 'mobile', 'number']),
                'name' => $pick($row, ['name', 'full_name']), 'company' => $pick($row, ['company', 'business', 'business_name']), 'opt_in' => $optIn], 'import');
            if (! $c) {
                $skipped++;

                continue;
            }
            if ($tags) {
                $c->addTags($tags);
                $c->save();
            }
            $added++;
        }

        return [$added, $skipped];
    }
}
