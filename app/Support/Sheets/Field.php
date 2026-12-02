<?php

namespace App\Support\Sheets;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * One spreadsheet column of an import/export dataset: how to write it out and how to read it back in.
 */
class Field
{
    public bool $required = false;

    /** @var array<string, string> */
    public array $options = [];

    public ?Closure $reader = null;

    public ?Closure $writer = null;

    public function __construct(public string $header, public string $attr, public string $type = 'text', public ?string $locale = null, public int $max = 0) {}

    public static function text(string $header, ?string $attr = null, int $max = 190): static
    {
        return new static($header, $attr ?? $header, 'text', max: $max);
    }

    public static function longText(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'text', max: 60000);
    }

    /** @return list<static> English and Bangla columns for a translatable field, e.g. name_en and name_bn. */
    public static function translated(string $attr, int $max = 190, bool $required = false): array
    {
        $en = new static($attr.'_en', $attr, 'text', 'en', $max);
        $en->required = $required;

        return [$en, new static($attr.'_bn', $attr, 'text', 'bn', $max)];
    }

    public static function bool(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'bool');
    }

    public static function int(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'int');
    }

    public static function money(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'decimal');
    }

    public static function date(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'date');
    }

    /** A list kept as an array, written as "a | b | c". */
    public static function list(string $header, ?string $attr = null): static
    {
        return new static($header, $attr ?? $header, 'list');
    }

    /** @param  array<string, string>  $options  value => label */
    public static function choice(string $header, array $options, ?string $attr = null): static
    {
        $f = new static($header, $attr ?? $header, 'choice');
        $f->options = $options;

        return $f;
    }

    public function required(bool $on = true): static
    {
        $this->required = $on;

        return $this;
    }

    /** Custom read: fn (Model $m, string $value): ?string (an error message, or null). */
    public function readUsing(Closure $fn): static
    {
        $this->reader = $fn;

        return $this;
    }

    /** Custom write: fn (Model $m): mixed */
    public function writeUsing(Closure $fn): static
    {
        $this->writer = $fn;

        return $this;
    }

    public function export(Model $m): mixed
    {
        if ($this->writer) {
            return ($this->writer)($m);
        }
        $v = $m->getAttribute($this->attr);
        if ($this->locale) {
            return is_array($v) ? ($v[$this->locale] ?? null) : ($this->locale === 'en' ? $v : null);
        }

        return match ($this->type) {
            'date' => $v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i') : $v,
            'list' => is_array($v) ? implode(' | ', array_map(fn ($x) => is_scalar($x) ? (string) $x : json_encode($x), $v)) : $v,
            'bool' => $v === null ? null : ($v ? 'yes' : 'no'),
            default => $v,
        };
    }

    /** Puts a cell value on the model. Returns an error message, or null when the value is fine. */
    public function apply(Model $m, string $value): ?string
    {
        if ($this->reader) {
            return ($this->reader)($m, $value);
        }
        if ($value === '') {
            if ($this->required) {
                return $this->header.' is required';
            }
            if ($this->locale) {
                $all = (array) ($m->getAttribute($this->attr) ?? []);
                unset($all[$this->locale]);
                $m->setAttribute($this->attr, $all ?: null);
            } else {
                $m->setAttribute($this->attr, match ($this->type) {
                    'bool' => false, 'list' => [], default => null
                });
            }

            return null;
        }

        switch ($this->type) {
            case 'bool':
                $b = self::toBool($value);
                if ($b === null) {
                    return $this->header.': use yes or no';
                }
                $m->setAttribute($this->attr, $b);

                return null;
            case 'int':
            case 'decimal':
                $n = str_replace([',', '৳', '$', ' ', 'Tk', 'tk', 'BDT'], '', $value);
                if (! is_numeric($n) || ($this->type === 'int' && (string) (int) $n !== ltrim($n, '+'))) {
                    return $this->header.': "'.$value.'" is not a '.($this->type === 'int' ? 'whole ' : '').'number';
                }
                $m->setAttribute($this->attr, $this->type === 'int' ? (int) $n : round((float) $n, 2));

                return null;
            case 'date':
                try {
                    $m->setAttribute($this->attr, Carbon::parse($value));
                } catch (Throwable) {
                    return $this->header.': "'.$value.'" is not a date (use 2026-12-31)';
                }

                return null;
            case 'list':
                $m->setAttribute($this->attr, array_values(array_filter(array_map('trim', preg_split('/\s*[|\n]\s*/', $value)), fn ($x) => $x !== '')));

                return null;
            case 'choice':
                $key = collect($this->options)->keys()->first(fn ($k) => strcasecmp((string) $k, $value) === 0)
                    ?? collect($this->options)->search(fn ($label) => strcasecmp($label, $value) === 0);
                if ($key === null || $key === false) {
                    return $this->header.': "'.$value.'" is not one of '.implode(', ', array_keys($this->options));
                }
                $m->setAttribute($this->attr, (string) $key);

                return null;
        }

        if ($this->max && mb_strlen($value) > $this->max) {
            return $this->header.' is longer than '.$this->max.' characters';
        }
        if ($this->locale) {
            $m->setAttribute($this->attr, array_merge((array) ($m->getAttribute($this->attr) ?? []), [$this->locale => $value]));
        } else {
            $m->setAttribute($this->attr, $value);
        }

        return null;
    }

    public static function toBool(string $v): ?bool
    {
        $v = mb_strtolower(trim($v));

        return match (true) {
            in_array($v, ['1', 'yes', 'y', 'true', 'on', 'active', 'হ্যাঁ'], true) => true,
            in_array($v, ['0', 'no', 'n', 'false', 'off', 'inactive', 'না'], true) => false,
            default => null,
        };
    }
}
