<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadActivity extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'note' => 'Note', 'call' => 'Call', 'whatsapp' => 'WhatsApp', 'email' => 'E-mail', 'meeting' => 'Meeting',
        'stage' => 'Stage changed', 'quote' => 'Quotation',
    ];

    protected $guarded = ['id'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
