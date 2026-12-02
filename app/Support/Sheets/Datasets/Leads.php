<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Lead;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Model;

/** Matched by id only: one person can be several leads. */
class Leads extends Dataset
{
    public function label(): string
    {
        return 'leads';
    }

    public function model(): string
    {
        return Lead::class;
    }

    protected function newRecord(): Model
    {
        return new Lead(['status' => 'new', 'source' => 'import']);
    }

    protected function title(Model $record): string
    {
        return trim($record->name.' '.($record->email ?: $record->phone));
    }

    protected function columns(): array
    {
        return [
            Field::text('name')->required(),
            Field::text('email'),
            Field::text('phone', max: 40),
            Field::text('company'),
            Field::choice('division', Products::DIVISIONS),
            Field::text('service_interest'),
            Field::text('budget'),
            Field::longText('message'),
            Field::choice('status', Lead::STAGES),
            Field::money('value'),
            Field::text('next_action'),
            Field::date('next_action_at'),
            Field::text('lost_reason'),
            Field::longText('notes'),
            Field::text('source', max: 60),
            Field::text('handled_by')->writeUsing(fn (Lead $l) => $l->assignee?->name)->readUsing(fn () => null),
            Field::text('campaign')->writeUsing(fn (Lead $l) => $l->utm['campaign'] ?? null)->readUsing(fn () => null),
            Field::date('created_at')->readUsing(fn () => null),
        ];
    }

    protected function check(Model $record): ?string
    {
        if (blank($record->email) && blank($record->phone)) {
            return 'give an email or a phone number';
        }
        if (filled($record->email) && ! filter_var($record->email, FILTER_VALIDATE_EMAIL)) {
            return 'email "'.$record->email.'" is not valid';
        }

        return null;
    }
}
