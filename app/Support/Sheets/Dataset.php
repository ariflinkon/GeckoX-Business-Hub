<?php

namespace App\Support\Sheets;

use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Something the admin can export to a spreadsheet and import back: products, coupons, FAQs...
 * Rows are matched to existing records by "id" or by the natural key (slug, code, email), so a file
 * that was exported, edited and imported again updates records instead of adding copies.
 */
abstract class Dataset
{
    /** Plural, lower case: "products". */
    abstract public function label(): string;

    /** @return class-string<Model> */
    abstract public function model(): string;

    /** @return list<Field> */
    abstract protected function columns(): array;

    /** Header of the column that identifies a record besides "id" (null: id only). */
    public function key(): ?string
    {
        return null;
    }

    /** @return list<Field> */
    public function fields(): array
    {
        $fields = [Field::int('id')->readUsing(fn () => null)];
        foreach ($this->columns() as $c) {
            array_push($fields, ...(is_array($c) ? $c : [$c]));
        }

        return $fields;
    }

    /** @return list<string> */
    public function headers(): array
    {
        return array_map(fn (Field $f) => $f->header, $this->fields());
    }

    public function query(): Builder
    {
        return ($this->model())::query()->orderBy('id');
    }

    protected function findByKey(string $value): ?Model
    {
        $field = collect($this->fields())->first(fn (Field $f) => $f->header === $this->key());

        return $this->query()->where($field?->attr ?? $this->key(), $value)->first();
    }

    protected function newRecord(): Model
    {
        return new ($this->model());
    }

    /** A final check once all cells are on the record. Returns an error message or null. */
    protected function check(Model $record): ?string
    {
        return null;
    }

    /** Shown in the preview for each row. */
    protected function title(Model $record): string
    {
        $key = $this->key();
        $field = $key ? collect($this->fields())->first(fn (Field $f) => $f->header === $key) : null;

        return (string) ($field ? $field->export($record) : '#'.$record->getKey());
    }

    /** @return Generator<int, array<int, mixed>> */
    public function rows(iterable $records): Generator
    {
        $fields = $this->fields();
        foreach ($records as $r) {
            yield array_map(fn (Field $f) => $f->export($r), $fields);
        }
    }

    /**
     * Reads the file and, when $save is true, writes the good rows. Rows with problems are skipped.
     *
     * @return array{created:int, updated:int, unchanged:int, errors:list<array{0:int,1:string}>, ignored:list<string>, missing:list<string>, sample:list<array{0:int,1:string,2:string}>}
     */
    public function run(string $path, bool $save): array
    {
        $out = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'errors' => [], 'ignored' => [], 'missing' => [], 'sample' => []];
        $fields = collect($this->fields())->keyBy('header');
        $key = $this->key();
        $seen = [];
        $headChecked = false;

        $work = function () use ($path, $save, $fields, $key, &$seen, &$headChecked, &$out) {
            $count = 0;
            foreach (Sheet::read($path) as $line => $row) {
                if (! $headChecked) {
                    $headChecked = true;
                    $known = $fields->keys()->intersect(array_keys($row));
                    if ($known->diff(['id'])->isEmpty()) {
                        throw new RuntimeException('None of the column names match. Export the list first and use that file: its first row has the right names ('.implode(', ', array_slice($this->headers(), 0, 6)).', ...).');
                    }
                    $out['ignored'] = array_values(array_diff(array_filter(array_keys($row)), $fields->keys()->all()));
                    $out['missing'] = $fields->filter(fn (Field $f) => $f->required && ! array_key_exists($f->header, $row))->keys()->values()->all();
                }
                if (++$count > Sheet::MAX_ROWS) {
                    $out['errors'][] = [$line, 'Only the first '.Sheet::MAX_ROWS.' rows are read. Split the file and import the rest separately.'];
                    break;
                }

                // which record is this row?
                $record = null;
                $id = $row['id'] ?? '';
                if ($id !== '') {
                    if (! ctype_digit($id) || ! ($record = $this->query()->whereKey((int) $id)->first())) {
                        $out['errors'][] = [$line, 'No '.str($this->label())->singular().' with id '.$id.'. Clear the id cell to add it as new.'];

                        continue;
                    }
                } elseif ($key && ($row[$key] ?? '') !== '') {
                    $record = $this->findByKey($row[$key]);
                }
                $ident = $record?->getKey() ? 'id:'.$record->getKey() : ($key && ($row[$key] ?? '') !== '' ? 'key:'.mb_strtolower($row[$key]) : null);
                if ($ident && isset($seen[$ident])) {
                    $out['errors'][] = [$line, 'Same '.($key ?? 'id').' as row '.$seen[$ident].'. Keep one of them.'];

                    continue;
                }
                $isNew = ! $record;
                $record ??= $this->newRecord();

                $problems = [];
                foreach ($fields as $header => $field) {
                    if ($header === 'id') {
                        continue;
                    }
                    if (! array_key_exists($header, $row)) {
                        if ($isNew && $field->required) {
                            $problems[] = $header.' is required';
                        }

                        continue;
                    }
                    if ($err = $field->apply($record, $row[$header])) {
                        $problems[] = $err;
                    }
                }
                if (! $problems && ($err = $this->check($record))) {
                    $problems[] = $err;
                }
                if ($problems) {
                    $out['errors'][] = [$line, implode('; ', array_unique($problems))];

                    continue;
                }
                if ($ident) {
                    $seen[$ident] = $line;
                }

                $action = $isNew ? 'created' : ($record->isDirty() ? 'updated' : 'unchanged');
                $out[$action]++;
                if (count($out['sample']) < 8 && $action !== 'unchanged') {
                    $out['sample'][] = [$line, $action, $this->title($record)];
                }
                if ($save && $action !== 'unchanged') {
                    $record->save();
                    if ($key && $isNew) {
                        $seen['id:'.$record->getKey()] = $line;
                    }
                }
            }
            if (! $headChecked) {
                throw new RuntimeException('The file has column names but no rows.');
            }
        };

        $save ? DB::transaction($work) : $work();

        if ($save) {
            Log::info('Import of '.$this->label().' by admin '.auth()->id().": {$out['created']} added, {$out['updated']} updated, ".count($out['errors']).' skipped');
        }

        return $out;
    }
}
