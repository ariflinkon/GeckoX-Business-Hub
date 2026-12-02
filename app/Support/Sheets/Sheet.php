<?php

namespace App\Support\Sheets;

use BackedEnum;
use DateTimeInterface;
use Filament\Support\Contracts\HasLabel;
use Generator;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reads and writes spreadsheets for the admin's export and import buttons.
 * Excel (.xlsx) and CSV both work. Files are streamed row by row, so big lists stay light on memory.
 */
class Sheet
{
    public const FORMATS = ['xlsx' => 'Excel (.xlsx)', 'csv' => 'CSV (.csv)'];

    public const MAX_ROWS = 5000;

    /**
     * @param  list<string>  $headers
     * @param  \Closure(): iterable<array<int, mixed>>  $rows
     */
    public static function download(string $name, string $format, array $headers, \Closure $rows, bool $stamp = true): StreamedResponse
    {
        $format = array_key_exists($format, self::FORMATS) ? $format : 'xlsx';
        $file = str($name)->slug()->append($stamp ? '-'.now()->format('Y-m-d') : '', '.'.$format)->toString();

        return response()->streamDownload(function () use ($format, $headers, $rows) {
            if ($format === 'csv') {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");   // lets Excel read Bangla text in a CSV correctly
                fputcsv($out, $headers);
                foreach ($rows() as $row) {
                    fputcsv($out, array_map(fn ($v) => self::csvSafe(self::plain($v)), $row));
                }
                fclose($out);

                return;
            }
            $writer = new XlsxWriter;
            $writer->openToFile('php://output');
            $writer->addRow(self::xlsxRow($headers, (new Style)->setFontBold()));
            foreach ($rows() as $row) {
                $writer->addRow(self::xlsxRow(array_map(fn ($v) => self::cell($v), $row)));
            }
            $writer->close();
        }, $file, ['Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Rows of an uploaded .xlsx or .csv file, keyed by the lower-case header names of the first row.
     *
     * @return Generator<int, array<string, string>> row number in the file => values
     */
    public static function read(string $path): Generator
    {
        $head = null;
        $n = 0;
        foreach (self::rawRows($path) as $cells) {
            $n++;
            if ($head === null) {
                $head = array_map(fn ($h) => self::header((string) $h), $cells);
                if (! array_filter($head)) {
                    throw new RuntimeException('The first row must hold the column names.');
                }

                continue;
            }
            $cells = array_map(fn ($v) => self::text($v), $cells);
            if (! array_filter($cells, fn ($v) => $v !== '')) {
                continue;   // blank line
            }
            $row = [];
            foreach ($head as $i => $key) {
                if ($key !== '' && ! array_key_exists($key, $row)) {
                    $row[$key] = $cells[$i] ?? '';
                }
            }
            yield $n => $row;
        }
        if ($head === null) {
            throw new RuntimeException('The file is empty.');
        }
    }

    /** @return iterable<array<int, mixed>> */
    protected static function rawRows(string $path): iterable
    {
        $kind = self::kind($path);
        if ($kind === 'xlsx') {
            $reader = new XlsxReader;
            $reader->open($path);
            try {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        yield $row->toArray();
                    }
                    break;   // the first sheet only
                }
            } finally {
                $reader->close();
            }

            return;
        }
        $fh = fopen($path, 'r');
        if (! $fh) {
            throw new RuntimeException('The file could not be opened.');
        }
        $first = (string) fgets($fh);
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($fh);
        try {
            while (($row = fgetcsv($fh, null, $delimiter, '"', '')) !== false) {
                yield $row;
            }
        } finally {
            fclose($fh);
        }
    }

    /** "xlsx" or "csv", from the file's first bytes (uploads keep random names). */
    public static function kind(string $path): string
    {
        $fh = @fopen($path, 'r');
        $magic = $fh ? (string) fread($fh, 4) : '';
        $fh && fclose($fh);

        return $magic === "PK\x03\x04" ? 'xlsx' : 'csv';
    }

    protected static function header(string $h): string
    {
        $h = strtolower(trim(str_replace("\xEF\xBB\xBF", '', $h)));

        return trim(preg_replace('/[^a-z0-9]+/', '_', $h), '_');
    }

    /** A cell value from a file as trimmed text. Excel dates become "Y-m-d H:i". */
    protected static function text(mixed $v): string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format($v->format('H:i:s') === '00:00:00' ? 'Y-m-d' : 'Y-m-d H:i');
        }
        if (is_bool($v)) {
            return $v ? 'yes' : 'no';
        }
        if (is_float($v) && floor($v) === $v && abs($v) < 1e15) {
            return (string) (int) $v;
        }
        $v = trim((string) $v);

        // undo the guard added on export (see csvSafe)
        return preg_match("/^'[=+\-@]/", $v) ? substr($v, 1) : $v;
    }

    /** Any value as something a spreadsheet cell can hold. */
    public static function plain(mixed $v): string|int|float|null
    {
        return match (true) {
            $v === null => null,
            is_bool($v) => $v ? 'yes' : 'no',
            is_int($v), is_float($v) => $v,
            $v instanceof DateTimeInterface => $v->format('Y-m-d H:i'),
            $v instanceof HasLabel => (string) $v->getLabel(),
            $v instanceof BackedEnum => (string) $v->value,
            is_array($v) => array_is_list($v)
                ? implode(' | ', array_map(fn ($x) => is_scalar($x) || $x === null ? (string) $x : json_encode($x, JSON_UNESCAPED_UNICODE), $v))
                : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => (string) $v,
        };
    }

    protected static function cell(mixed $v): string|int|float|null
    {
        $v = self::plain($v);
        if (is_string($v) && is_numeric($v) && ! preg_match('/^0\d|e/i', $v) && strlen($v) < 15) {
            return str_contains($v, '.') ? (float) $v : (int) $v;
        }

        return $v;
    }

    /** Text always goes in as text, never as a formula. */
    protected static function xlsxRow(array $values, ?Style $style = null): Row
    {
        return new Row(array_map(fn ($v) => is_string($v) && $v !== '' ? new StringCell($v, null) : Cell::fromValue($v), array_values($values)), $style);
    }

    /** Stops a spreadsheet app from running a cell that starts with = + - @ as a formula. */
    protected static function csvSafe(string|int|float|null $v): string|int|float|null
    {
        return is_string($v) && $v !== '' && ! is_numeric($v) && in_array($v[0], ['=', '+', '-', '@'], true) ? "'".$v : $v;
    }
}
