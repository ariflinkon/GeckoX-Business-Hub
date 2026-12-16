<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One use of a coupon on an order; counts toward the coupon's per-customer limit. */
class CouponRedemption extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['discount' => 'decimal:2'];

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
