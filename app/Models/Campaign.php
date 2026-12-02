<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'budget' => 'decimal:2',
    ];

    public function page()
    {
        return $this->belongsTo(Page::class);
    }

    public function leadCount(): int
    {
        return $this->utm_campaign ? Lead::where('utm->campaign', $this->utm_campaign)->count() : 0;
    }

    public function paidOrders()
    {
        return Order::where('payment_status', 'paid')->where('utm->campaign', $this->utm_campaign ?? '__none__');
    }
}
