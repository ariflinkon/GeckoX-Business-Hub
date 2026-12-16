<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\PopupCampaign;
use Illuminate\Http\Request;

/** Popup campaigns on the website: view / click counts, and "apply this coupon" (saved for the next checkout). */
class PromoController extends Controller
{
    /** Beacon from the popup script: a view or a click. Counted with a plain update, so pages are not rebuilt. */
    public function hit(Request $request, int $popup)
    {
        $column = $request->input('type') === 'click' ? 'clicks' : 'views';
        PopupCampaign::query()->whereKey($popup)->increment($column);

        return response()->noContent();
    }

    /** /coupon/CODE?next=/products: remember the coupon for checkout, then go on. */
    public function apply(Request $request, string $code)
    {
        $coupon = Coupon::findCode($code);
        if ($coupon && $coupon->isLive()) {
            $request->session()->put('coupon', $coupon->code);
        }
        $next = (string) $request->query('next', '');
        $next = str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : null;

        return $next ? redirect()->to($next) : redirect()->back(fallback: url('/'));
    }
}
