<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobApplication extends Model
{
    protected $guarded = ['id'];

    public function opening()
    {
        return $this->belongsTo(CareerOpening::class, 'career_opening_id');
    }
}
