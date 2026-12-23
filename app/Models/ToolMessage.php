<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One message an online tool asked this website to send. The text itself is only in the channel's own queue. */
class ToolMessage extends Model
{
    protected $guarded = ['id'];

    public function sms()
    {
        return $this->belongsTo(SmsMessage::class, 'sms_message_id');
    }

    /** @return array{status: string, error: ?string} handed (waiting here), sent or failed */
    public function state(): array
    {
        return match (true) {
            $this->channel === 'email' || $this->status === 'failed' => ['status' => $this->status, 'error' => $this->error],
            $this->sms === null => ['status' => 'failed', 'error' => 'removed'],
            in_array($this->sms->status, ['sent', 'delivered'], true) => ['status' => 'sent', 'error' => null],
            in_array($this->sms->status, ['failed', 'cancelled'], true) => ['status' => 'failed', 'error' => $this->sms->error],
            default => ['status' => 'handed', 'error' => null],
        };
    }
}
