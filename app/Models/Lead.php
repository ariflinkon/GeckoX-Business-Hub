<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    /** Pipeline stages in order. Won and lost close the deal. */
    public const STAGES = [
        'new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost',
    ];

    public const OPEN = ['new', 'contacted', 'qualified', 'proposal'];

    protected $guarded = ['id'];

    protected $casts = [
        'utm' => 'array',
        'value' => 'decimal:2',
        'next_action_at' => 'datetime',
        'stage_changed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected $attributes = ['status' => 'new'];

    protected static function booted(): void
    {
        static::saving(function (Lead $lead) {
            if ($lead->isDirty('status')) {
                $lead->stage_changed_at = now();
                $lead->closed_at = in_array($lead->status, ['won', 'lost'], true) ? now() : null;
            }
        });
        static::updated(function (Lead $lead) {
            if ($lead->wasChanged('status')) {
                $lead->activities()->create([
                    'type' => 'stage', 'user_id' => auth()->id(), 'created_at' => now(),
                    'body' => (self::STAGES[$lead->getOriginal('status')] ?? $lead->getOriginal('status')).' → '.(self::STAGES[$lead->status] ?? $lead->status)
                        .($lead->status === 'lost' && $lead->lost_reason ? ' ('.$lead->lost_reason.')' : ''),
                ]);
            }
        });
    }

    public function activities()
    {
        return $this->hasMany(LeadActivity::class)->latest('created_at')->latest('id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function quotes()
    {
        return $this->hasMany(Quote::class);
    }

    public function scopeOpen(Builder $q): void
    {
        $q->whereIn('status', self::OPEN);
    }

    /** Open leads whose next step is today or already late. */
    public function scopeFollowUpDue(Builder $q): void
    {
        static::dueFilter($q);
    }

    public static function dueFilter(Builder $q): Builder
    {
        return $q->whereIn('status', self::OPEN)->whereNotNull('next_action_at')->where('next_action_at', '<=', now()->endOfDay());
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, self::OPEN, true) && $this->next_action_at && $this->next_action_at->lt(now()->startOfDay());
    }

    public static function stageColor(?string $stage): string
    {
        return match ($stage) {
            'new' => 'warning', 'contacted' => 'info', 'qualified' => 'primary', 'proposal' => 'violet', 'won' => 'success', 'lost' => 'danger', default => 'gray'
        };
    }

    public function log(string $type, ?string $body): LeadActivity
    {
        return $this->activities()->create(['type' => $type, 'body' => $body, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
