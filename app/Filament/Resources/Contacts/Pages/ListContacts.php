<?php

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Resources\Contacts\ContactResource;
use App\Models\Contact;
use App\Services\Marketing\Contacts;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Toggle;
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
                Action::make('import')->label('Import CSV')->icon('heroicon-o-arrow-up-tray')
                    ->modalDescription('A CSV with a header row: email, phone, name (any order; other columns are ignored).')
                    ->schema([
                        FileUpload::make('file')->label('CSV file')->disk('local')->directory('imports')->acceptedFileTypes(['text/csv', 'text/plain', 'application/vnd.ms-excel'])->required(),
                        TagsInput::make('tags')->label('Tag everyone in this file')->suggestions(fn () => array_values(Contact::allTags())),
                        Toggle::make('opt_in')->label('These people agreed to get offers and news')
                            ->helperText('Leave off for lists you bought or copied: sending to people who did not agree gets mailboxes blocked.'),
                    ])
                    ->action(function (array $data, Contacts $contacts) {
                        $path = Storage::disk('local')->path($data['file']);
                        [$added, $skipped] = $this->import($path, $data['tags'] ?? [], (bool) ($data['opt_in'] ?? false), $contacts);
                        Storage::disk('local')->delete($data['file']);
                        Notification::make()->title("{$added} imported, {$skipped} skipped")->success()->send();
                    }),
                Action::make('export')->label('Export CSV')->icon('heroicon-o-arrow-down-tray')
                    ->action(fn () => response()->streamDownload(function () {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['name', 'email', 'phone', 'language', 'from', 'tags', 'opted_in', 'unsubscribed', 'orders', 'spent', 'last_order']);
                        Contact::orderBy('id')->chunk(500, fn ($rows) => $rows->each(fn (Contact $c) => fputcsv($out, [
                            $c->name, $c->email, $c->phone, $c->locale, implode('|', $c->sources ?? []), implode('|', $c->tags ?? []),
                            $c->email_opt_in ? 'yes' : 'no', $c->unsubscribed_at?->toDateString(), $c->orders_count, $c->total_spent, $c->last_order_at?->toDateString(),
                        ])));
                        fclose($out);
                    }, 'contacts-'.now()->format('Y-m-d').'.csv')),
            ])->label('More')->icon('heroicon-m-ellipsis-vertical')->button()->color('gray'),
        ];
    }

    /** @return array{0:int,1:int} */
    protected function import(string $path, array $tags, bool $optIn, Contacts $contacts): array
    {
        $added = $skipped = 0;
        $fh = fopen($path, 'r');
        $head = array_map(fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), fgetcsv($fh) ?: []);
        $col = fn (array $names) => collect($names)->map(fn ($n) => array_search($n, $head, true))->first(fn ($i) => $i !== false);
        [$e, $p, $n] = [$col(['email', 'e-mail', 'mail']), $col(['phone', 'mobile', 'number']), $col(['name', 'full name', 'full_name'])];
        while (($row = fgetcsv($fh)) !== false) {
            $c = $contacts->touch(['email' => $e !== null ? ($row[$e] ?? null) : null, 'phone' => $p !== null ? ($row[$p] ?? null) : null, 'name' => $n !== null ? ($row[$n] ?? null) : null, 'opt_in' => $optIn], 'import');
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
        fclose($fh);

        return [$added, $skipped];
    }
}
