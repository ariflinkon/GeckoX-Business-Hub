<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Testimonial;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonials extends Dataset
{
    public function label(): string
    {
        return 'testimonials';
    }

    public function model(): string
    {
        return Testimonial::class;
    }

    public function query(): Builder
    {
        return Testimonial::query()->orderBy('sort')->orderBy('id');
    }

    protected function newRecord(): Model
    {
        return new Testimonial(['is_active' => true, 'rating' => 5, 'sort' => 0]);
    }

    protected function title(Model $record): string
    {
        return (string) $record->name;
    }

    protected function columns(): array
    {
        return [
            Field::text('name')->required(),
            Field::text('company'),
            Field::choice('division', Products::DIVISIONS),
            Field::translated('role', 190),
            Field::translated('quote', 5000, true),
            Field::int('rating'),
            Field::text('avatar', max: 500),
            Field::bool('is_active'),
            Field::int('sort'),
        ];
    }

    protected function check(Model $record): ?string
    {
        return filled($record->rating) && ($record->rating < 1 || $record->rating > 5) ? 'rating must be 1 to 5' : null;
    }
}
