<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One message that an online tool sent through this website. */
class ToolMessage extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['mail' => 'encrypted:array'];

    /** @return BelongsTo<SmsMessage, $this> */
    public function sms(): BelongsTo
    {
        return $this->belongsTo(SmsMessage::class, 'sms_message_id');
    }
}
