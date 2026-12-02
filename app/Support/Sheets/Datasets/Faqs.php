<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Faq;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Faqs extends Dataset
{
    public function label(): string
    {
        return 'FAQs';
    }

    public function model(): string
    {
        return Faq::class;
    }

    public function query(): Builder
    {
        return Faq::query()->orderBy('group')->orderBy('sort')->orderBy('id');
    }

    protected function newRecord(): Model
    {
        return new Faq(['group' => 'general', 'is_active' => true, 'sort' => 0]);
    }

    protected function title(Model $record): string
    {
        return (string) ($record->question['en'] ?? '');
    }

    protected function columns(): array
    {
        return [
            Field::choice('group', ['general' => 'General', 'studio' => 'Studio', 'technology' => 'Technology', 'billing' => 'Billing']),
            Field::translated('question', 500, true),
            Field::translated('answer', 60000, true),
            Field::bool('is_active'),
            Field::int('sort'),
        ];
    }
}
