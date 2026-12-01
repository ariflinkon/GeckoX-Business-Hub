<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;

/** A one-off e-mail or SMS campaign to a segment. */
class Broadcast extends Model
{
    use HasTranslations;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'draft', 'channel' => 'email', 'recipients' => 0];

    protected array $translatable = ['subject', 'preheader', 'body', 'sms_text'];

    protected $casts = ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'finished_at' => 'datetime'];

    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'sending' => 'Sending', 'sent' => 'Sent', 'cancelled' => 'Cancelled'];

    public function segment()
    {
        return $this->belongsTo(Segment::class);
    }

    public function messages()
    {
        return $this->hasMany(MarketingMessage::class);
    }

    public function editable(): bool
    {
        return in_array($this->status, ['draft', 'scheduled'], true);
    }

    /** @return array{queued:int, sent:int, failed:int, opened:int, clicked:int, unsubscribed:int} */
    public function stats(): array
    {
        $row = $this->messages()->selectRaw("sum(status = 'queued') as queued, sum(status = 'sent') as sent, sum(status = 'failed') as failed,
            sum(opened_at is not null) as opened, sum(clicked_at is not null) as clicked, sum(unsubscribed_at is not null) as unsubscribed")->first();

        return array_map('intval', $row?->only(['queued', 'sent', 'failed', 'opened', 'clicked', 'unsubscribed']) ?? []) + ['queued' => 0, 'sent' => 0, 'failed' => 0, 'opened' => 0, 'clicked' => 0, 'unsubscribed' => 0];
    }
}
