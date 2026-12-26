<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\License;
use App\Models\Plan;
use App\Models\Product;
use App\Models\User;
use App\Services\OnlineTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Opens every online tool the same way: sign in, a package, one short setup, and into the tool. See docs/online-tools.md. */
class ToolController extends Controller
{
    /** Every "Open" button. Somebody who has not set the tool up yet does that here first. */
    public function start(Request $request, string $tool, OnlineTools $tools)
    {
        abort_unless($tools->ready($tool), 404);
        $user = $request->user();
        try {
            $setup = $tools->setup($tool, $user);
        } catch (Throwable $e) {
            Log::warning("Online tool $tool did not answer the setup question: ".$e->getMessage());

            return response()->view('portal.tool-start', $this->page($tool, 'silent'), 503);
        }
        if ($setup === null || ($setup['ready'] ?? false)) {
            return $this->enter($tool, $user);
        }
        $access = $tools->access($tool, $user);
        $state = in_array($access['status'] ?? null, ['active', 'grace'], true) ? 'setup' : 'no_plan';

        return view('portal.tool-start', $this->page($tool, $state) + ['access' => $access, 'member' => $setup['member'] ?? false, 'fields' => $setup['fields'] ?? [], 'missing' => $setup['missing'] ?? null]);
    }

    public function storeSetup(Request $request, string $tool, OnlineTools $tools)
    {
        abort_unless($tools->ready($tool), 404);
        $user = $request->user();
        $request->validate(['answers' => 'required|array|max:30', 'answers.company' => 'required|string|max:160'], [], ['answers.company' => __('tools.setup.company')]);
        // The tool checks its own fields.
        $answers = $request->input('answers');
        try {
            $errors = $tools->saveSetup($tool, $user, $answers);
        } catch (Throwable $e) {
            Log::warning("Online tool $tool did not take the setup: ".$e->getMessage());

            // It may have been saved all the same. The first page asks the tool again and goes on if so.
            return redirect()->route('tools.start', $tool)->withInput()->withErrors(['tool' => __('tools.setup.not_saved')]);
        }
        if ($errors !== []) {
            return redirect()->route('tools.start', $tool)->withInput()->withErrors($errors);
        }
        if (blank($user->company)) {
            $user->update(['company' => $answers['company']]);
        }

        return $this->enter($tool, $user);
    }

    /** The tool signs the visitor in again when somebody else is still signed in there. */
    protected function enter(string $tool, User $user)
    {
        return redirect()->away(OnlineTools::url($tool, 'login').'?as='.$user->id)->withHeaders(['Cache-Control' => 'no-store']);
    }

    /** @return array<string, mixed> */
    protected function page(string $tool, string $state): array
    {
        $product = Product::where('license_product_code', $tool)->first();

        return ['tool' => $tool, 'state' => $state, 'product' => $product, 'name' => $product?->tr('name') ?? $tool];
    }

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
        // One owner, several institutes: the tool says which licence is meant, or that a new one is wanted.
        $many = (bool) config("tools.$tool.many");
        $license = $request->user() && ! ($many && $request->boolean('new_license')) ? License::query()->where('user_id', $request->user()->id)->where('product_code', $tool)
            ->whereNotIn('status', ['converted', 'revoked'])
            ->when($many && is_string($request->query('license')), fn ($q) => $q->where('license_id', $request->query('license')))->orderByRaw("type = 'trial'")->orderByDesc('expires_at')->first() : null;
        // The package the customer picked inside the tool: straight to its order form.
        $wanted = $request->query('plan');
        $plan = is_string($wanted) ? Plan::where(['license_plan' => $wanted, 'license_months' => (int) $request->query('months'), 'is_active' => true, 'is_trial' => false])
            ->whereHas('product', fn ($q) => $q->where('license_product_code', $tool)->where('is_active', true))->first() : null;
        if ($plan) {
            return redirect()->route('checkout.show', array_filter(['plan' => $plan->id, 'coupon' => is_string($request->query('coupon')) ? $request->query('coupon') : null,
                'upgrade' => $license?->isTrial() ? $license->license_id : null]));
        }
        if ($license) {
            return redirect()->to($license->portalUrl().($license->isTrial() ? '#upgrade' : '#renew'));
        }

        return redirect()->to(Product::where('license_product_code', $tool)->where('is_active', true)->firstOrFail()->url().'#pricing');
    }
}
