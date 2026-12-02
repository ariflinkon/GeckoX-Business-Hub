<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ticket extends Model
{
    public const STATUSES = ['open' => 'Waiting for us', 'answered' => 'Waiting for customer', 'closed' => 'Closed'];

    public const CATEGORIES = ['technical' => 'Technical help', 'license' => 'License or activation', 'billing' => 'Payment or invoice', 'other' => 'Something else'];

    protected $guarded = ['id'];

    protected $casts = ['last_reply_at' => 'datetime', 'closed_at' => 'datetime'];

    protected $attributes = ['status' => 'open', 'priority' => 'normal', 'category' => 'technical'];

    protected static function booted(): void
    {
        static::creating(function (Ticket $t) {
            do {
                $t->number = 'T-'.strtoupper(Str::random(6));
            } while (static::where('number', $t->number)->exists());
            $t->last_reply_at ??= now();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages()
    {
        return $this->hasMany(TicketMessage::class)->oldest('created_at')->oldest('id');
    }

    public static function statusColor(?string $s): string
    {
        return match ($s) {
            'open' => 'warning', 'answered' => 'info', default => 'gray'
        };
    }
}
