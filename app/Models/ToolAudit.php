<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What an administrator changed in an online tool from this admin, and why. Written before the change and never edited. */
class ToolAudit extends Model
{
    public const UPDATED_AT = null;

    /** "sent" stays when the tool never answered, so nobody can tell whether the change was made. */
    public const RESULTS = ['ok' => 'Done', 'refused' => 'Refused', 'sent' => 'No answer'];

    protected $guarded = ['id'];

    protected $casts = ['details' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
