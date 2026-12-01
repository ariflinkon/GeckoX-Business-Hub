<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A person the business can reach (see App\Services\Marketing\Contacts). */
class Contact extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['email_opt_in' => false, 'orders_count' => 0, 'total_spent' => 0];

    protected $casts = [
        'sources' => 'array',
        'tags' => 'array',
        'email_opt_in' => 'boolean',
        'opted_in_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
        'last_order_at' => 'datetime',
        'last_emailed_at' => 'datetime',
        'total_spent' => 'decimal:2',
    ];

    public const SOURCES = ['customer' => 'Customer', 'account' => 'Has an account', 'subscriber' => 'Newsletter', 'lead' => 'Enquiry', 'cart' => 'Unfinished checkout', 'import' => 'Imported'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function messages()
    {
        return $this->hasMany(MarketingMessage::class);
    }

    public function scopeEmailable(Builder $q): Builder
    {
        return $q->whereNotNull('email')->whereNull('unsubscribed_at');
    }

    public function firstName(): string
    {
        return trim(explode(' ', (string) $this->name)[0] ?? '');
    }

    public function addTags(array $tags): void
    {
        $this->tags = array_values(array_unique(array_filter([...($this->tags ?? []), ...array_map(fn ($t) => mb_strtolower(trim($t)), $tags)])));
    }

    /** Every tag in use, for pickers. */
    public static function allTags(): array
    {
        return static::query()->whereNotNull('tags')->pluck('tags')->flatten()->unique()->sort()->values()->mapWithKeys(fn ($t) => [$t => $t])->all();
    }
}
