<?php

namespace App\Models;

use App\Services\Marketing\Audience;
use Illuminate\Database\Eloquent\Model;

/** A saved audience: rules over contacts (see App\Services\Marketing\Audience). */
class Segment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['rules' => 'array'];

    public function broadcasts()
    {
        return $this->hasMany(Broadcast::class);
    }

    public function size(string $channel = 'email'): int
    {
        return app(Audience::class)->query((array) $this->rules, $channel)->count();
    }
}
