<?php

namespace App\Filament\Support;

use App\Models\CheckoutCart;
use App\Models\JobApplication;
use App\Models\Lead;
use App\Models\License;
use App\Models\Order;
use App\Models\Quote;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Sheet;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use RuntimeException;
use Throwable;

/**
 * "Export / import" menu for admin lists.
 *
 * Export downloads the rows the list shows right now (tab, filters, search and sort applied), as Excel or CSV.
 * Lists with a dataset export every editable field instead, so the file can be edited and imported back.
 * Import reads the file first and shows what would change; nothing is saved until the admin confirms.
 */
trait HasSpreadsheets
{
    #[Locked]
    public ?string $importFile = null;

    #[Locked]
    public ?string $importDataset = null;

    #[Locked]
    public array $importPreview = [];

    /**
     * Datasets this list can import. The key "main" is the list's own records; its export follows the list's filters.
     *
     * @return array<string, Dataset>
     */
    protected function sheetDatasets(): array
    {
        return [];
    }

    protected function spreadsheetActions(): ActionGroup
    {
        $sets = $this->sheetDatasets();
        $actions = [$this->sheetExportAction()];
        foreach ($sets as $key => $set) {
            if ($key !== 'main') {
                $actions[] = $this->sheetExportAction($key, $set);
            }
        }
        foreach ($sets as $key => $set) {
            $actions[] = $this->sheetImportAction($key, $set);
        }

        return ActionGroup::make($actions)->label($sets ? 'Export / import' : 'Export')->icon('heroicon-m-arrows-up-down')->button()->color('gray')
            ->visible(fn () => (bool) auth()->user()?->isAdmin());
    }

    protected function sheetFormat(): ToggleButtons
    {
        return ToggleButtons::make('format')->label('File type')->options(Sheet::FORMATS)->default('xlsx')->inline()->required();
    }

    protected function sheetExportAction(?string $key = null, ?Dataset $set = null): Action
    {
        $main = $key === null;
        $set ??= $this->sheetDatasets()['main'] ?? null;

        return Action::make($main ? 'sheetExport' : 'sheetExport_'.$key)
            ->label($main ? 'Export this list' : 'Export '.$set->label())
            ->icon('heroicon-o-arrow-down-tray')
            ->modalHeading($main ? 'Export '.str(static::getResource()::getPluralModelLabel())->lower() : 'Export '.$set->label())
            ->modalDescription($main
                ? 'Downloads the rows this list shows now, with the tab, filters and search you have set.'.($set ? ' The file has every field, so you can edit it and import it back.' : '')
                : 'Downloads all '.$set->label().'. Edit the file and import it back to change many at once.')
            ->schema([$this->sheetFormat()])
            ->modalSubmitActionLabel('Download')
            ->action(function (array $data) use ($main, $set) {
                $name = $set?->label() ?? static::getResource()::getPluralModelLabel();
                if ($set) {
                    $query = $main ? $this->getFilteredSortedTableQuery() : $set->query();

                    return Sheet::download($name, $data['format'], $set->headers(), fn () => $set->rows($query->lazy(500)));
                }

                return $this->sheetExportColumns($name, $data['format']);
            });
    }

    /** Lists of customers' records: their exports always start with name, phone and e-mail (ajl's rule). */
    protected static array $sheetPeople = [Order::class, CheckoutCart::class, Quote::class, Ticket::class, JobApplication::class, License::class, User::class, Lead::class];

    /** [name, phone, e-mail] of the person a row belongs to, or null when the list is not about people. */
    protected function sheetPerson(Model $r): ?array
    {
        if (! in_array($r::class, static::$sheetPeople, true)) {
            return null;
        }
        $a = fn (string $k) => array_key_exists($k, $r->getAttributes()) ? $r->getAttribute($k) : null;
        $u = $r instanceof User ? $r : ($a('user_id') ? $r->user : null);

        return [$a('customer_name') ?: $a('name') ?: $u?->name, $a('phone') ?: $u?->phone, $a('email') ?: $u?->email];
    }

    /** The list's visible columns, as shown on screen (labels, money, dates), without cutting long text. */
    protected function sheetExportColumns(string $name, string $format)
    {
        $query = $this->getFilteredSortedTableQuery();
        $people = in_array($query->getModel()::class, static::$sheetPeople, true);
        $columns = collect($this->getTable()->getVisibleColumns())
            ->filter(fn (Column $c) => filled($c->getLabel()))
            // Name, phone and e-mail come first, so they are not repeated further on.
            ->reject(fn (Column $c) => $people && in_array($c->getName(), ['customer_name', 'name', 'email', 'phone', 'user.name', 'user.email', 'user.phone'], true))
            ->values();
        if ($people && method_exists($query->getModel(), 'user')) {
            $query->with('user');
        }
        $headers = $columns->map(fn (Column $c) => strip_tags((string) $c->getLabel()))->all();

        return Sheet::download($name, $format, $people ? ['Name', 'Phone', 'E-mail', ...$headers] : $headers, function () use ($columns, $query) {
            foreach ($query->lazy(500) as $record) {
                $person = $this->sheetPerson($record) ?? [];
                yield [...$person, ...$columns->map(function (Column $c) use ($record) {
                    $c = $c->getCloneForRecord($record);
                    $state = $c->getState();
                    if (! $c instanceof TextColumn) {
                        return Sheet::plain($state);
                    }
                    $c->limit(null)->words(null);
                    $values = is_array($state) && array_is_list($state) ? $state : [$state];
                    $out = array_map(function ($v) use ($c) {
                        if ($v instanceof \DateTimeInterface || is_int($v) || is_float($v) || (is_string($v) && is_numeric($v))) {
                            return Sheet::plain($v);   // real dates and numbers, not "2 days ago" or "৳1,200.00"
                        }
                        try {
                            $v = $c->formatState($v);
                        } catch (Throwable) {
                        }
                        $v = Sheet::plain($v);

                        return is_string($v) ? trim(html_entity_decode(strip_tags($v), ENT_QUOTES)) : $v;
                    }, $values);

                    return count($out) === 1 ? $out[0] : implode(' | ', array_filter($out, fn ($x) => $x !== null && $x !== ''));
                })->all()];
            }
        });
    }

    protected function sheetImportAction(string $key, Dataset $set): Action
    {
        $headers = array_values(array_diff($set->headers(), ['id']));
        $match = $set->key() ? 'an id or an existing '.$set->key() : 'an id';

        return Action::make('sheetImport_'.$key)
            ->label('Import '.$set->label())
            ->icon('heroicon-o-arrow-up-tray')
            ->modalHeading('Import '.$set->label())
            ->modalDescription('Use an Excel or CSV file whose first row has the column names. The easiest way: export, edit the file, import it here. '
                .'Rows with '.$match.' update that record; other rows are added. A column you leave out keeps its current values. '
                .'You will see what changes before anything is saved.')
            ->schema([
                FileUpload::make('file')->label('Excel or CSV file')->disk('local')->directory('imports')->visibility('private')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'])
                    ->maxSize(5120)->required()
                    ->helperText('Columns: '.implode(', ', array_slice($headers, 0, 12)).(count($headers) > 12 ? ', ...' : '').'. Up to '.number_format(Sheet::MAX_ROWS).' rows.'),
            ])
            ->modalSubmitActionLabel('Check the file')
            ->action(function (array $data) use ($key, $set) {
                $this->sheetCleanup();
                $file = (string) $data['file'];
                try {
                    $preview = $set->run(Storage::disk('local')->path($file), false);
                } catch (RuntimeException $e) {
                    Storage::disk('local')->delete($file);
                    Notification::make()->title('Could not read the file')->body($e->getMessage())->danger()->persistent()->send();

                    return;
                } catch (Throwable $e) {
                    Storage::disk('local')->delete($file);
                    report($e);
                    Notification::make()->title('Could not read the file')->body('Save it as .xlsx or .csv (UTF-8) and try again.')->danger()->persistent()->send();

                    return;
                }
                $this->importFile = $file;
                $this->importDataset = $key;
                $this->importPreview = $preview;
                $this->replaceMountedAction('confirmImport');
            });
    }

    public function confirmImportAction(): Action
    {
        return Action::make('confirmImport')
            ->modalHeading(fn () => 'Check before importing '.($this->sheetDatasets()[$this->importDataset] ?? null)?->label())
            ->modalContent(fn () => view('filament.import-preview', ['p' => $this->importPreview, 'set' => $this->sheetDatasets()[$this->importDataset] ?? null]))
            ->modalSubmitActionLabel(function () {
                $n = ($this->importPreview['created'] ?? 0) + ($this->importPreview['updated'] ?? 0);

                return $n ? 'Import '.$n.' '.str('row')->plural($n) : 'Nothing to import';
            })
            ->modalSubmitAction(fn (Action $action) => $action->disabled((($this->importPreview['created'] ?? 0) + ($this->importPreview['updated'] ?? 0)) === 0))
            ->modalWidth('2xl')
            ->action(function () {
                abort_unless(auth()->user()?->isAdmin(), 403);
                $set = $this->sheetDatasets()[$this->importDataset] ?? null;
                $file = (string) $this->importFile;
                if (! $set || ! preg_match('#^imports/[A-Za-z0-9._-]+$#', $file) || str_contains($file, '..') || ! Storage::disk('local')->exists($file)) {
                    Notification::make()->title('The file is gone. Please upload it again.')->danger()->send();

                    return;
                }
                try {
                    $r = $set->run(Storage::disk('local')->path($file), true);
                } catch (Throwable $e) {
                    report($e);
                    Notification::make()->title('Import stopped, nothing was saved')->body($e instanceof RuntimeException ? $e->getMessage() : 'Please check the file and try again.')->danger()->persistent()->send();

                    return;
                } finally {
                    Storage::disk('local')->delete($file);
                    $this->importFile = $this->importDataset = null;
                    $this->importPreview = [];
                }
                Notification::make()->title('Import finished')
                    ->body("{$r['created']} added, {$r['updated']} updated".(count($r['errors']) ? ', '.count($r['errors']).' skipped because of problems' : '').'.')
                    ->success()->send();
                $this->resetTable();
            });
    }

    /** Removes uploads older than a day that were checked but never imported. */
    protected function sheetCleanup(): void
    {
        $disk = Storage::disk('local');
        foreach ($disk->files('imports') as $f) {
            if ($disk->lastModified($f) < now()->subDay()->getTimestamp()) {
                $disk->delete($f);
            }
        }
    }
}
