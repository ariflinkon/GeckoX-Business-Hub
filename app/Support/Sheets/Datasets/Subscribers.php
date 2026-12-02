<?php

namespace App\Support\Sheets\Datasets;

use App\Models\Subscriber;
use App\Support\Sheets\Dataset;
use App\Support\Sheets\Field;
use Illuminate\Database\Eloquent\Model;

class Subscribers extends Dataset
{
    public function label(): string
    {
        return 'subscribers';
    }

    public function model(): string
    {
        return Subscriber::class;
    }

    public function key(): ?string
    {
        return 'email';
    }

    protected function findByKey(string $value): ?Model
    {
        return Subscriber::where('email', mb_strtolower(trim($value)))->first();
    }

    protected function newRecord(): Model
    {
        return new Subscriber(['is_active' => true, 'locale' => 'en']);
    }

    protected function columns(): array
    {
        return [
            Field::text('email')->required()->readUsing(function (Subscriber $s, string $v) {
                $v = mb_strtolower(trim($v));
                if (! filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    return 'email "'.$v.'" is not valid';
                }
                $s->email = $v;

                return null;
            }),
            Field::choice('locale', ['en' => 'English', 'bn' => 'Bangla']),
            Field::bool('is_active'),
            Field::date('created_at')->readUsing(fn () => null),
        ];
    }
}
