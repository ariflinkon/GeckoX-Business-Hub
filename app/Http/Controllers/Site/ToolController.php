<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Product;
use App\Services\OnlineTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Opens an online tool with the website account, and sends the tool's "renew" links to the right place. */
class ToolController extends Controller
{
    /** The tool sent this visitor to sign in. They go back with a one-time code. */
    public function open(Request $request, string $tool, OnlineTools $tools)
    {
        abort_unless($tools->ready($tool), 404);
        $data = $request->validate(['state' => 'required|string|regex:/^[A-Za-z0-9]{32,64}$/', 'area' => 'nullable|in:app,admin']);
        $area = $data['area'] ?? 'app';
        abort_if($area === 'admin' && $request->user()->role !== 'admin', 403);

        return redirect()->away($tools->returnUrl($tool, $request->user(), $data['state'], $area))
            ->withHeaders(['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']);
    }

    /** Signed out of the tool, so signed out here too. The signature keeps other sites from signing people out. */
    public function close(Request $request, string $tool, OnlineTools $tools)
    {
        abort_unless($tools->ready($tool), 404);
        $user = $request->user();
        if ($user !== null && $tools->closes($tool, $user, (string) $request->query('time'), (string) $request->query('signature'))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->to(Product::where('license_product_code', $tool)->where('is_active', true)->first()?->url() ?? route('home'));
    }

    /** "Packages" inside the tool: the customer's licence with its renewals, else the packages on the product page. */
    public function plans(Request $request, string $tool)
    {
        abort_unless(OnlineTools::is($tool), 404);
        $license = $request->user() ? License::query()->where('user_id', $request->user()->id)->where('product_code', $tool)
            ->whereNotIn('status', ['converted', 'revoked'])->orderByRaw("type = 'trial'")->orderByDesc('expires_at')->first() : null;
        if ($license) {
            return redirect()->to(route('portal.license', $license->license_id).($license->isTrial() ? '#upgrade' : '#renew'));
        }

        return redirect()->to(Product::where('license_product_code', $tool)->where('is_active', true)->firstOrFail()->url().'#pricing');
    }
}
