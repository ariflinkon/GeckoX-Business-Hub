<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Account\SecondStep;
use App\Services\OnlineTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** My account, Security: the second step at sign-in and signing out other devices. */
class SecurityController extends Controller
{
    public function __construct(protected SecondStep $steps) {}

    public function show(Request $request)
    {
        $user = $request->user();

        return view('portal.security', ['on' => $this->steps->on($user), 'staff' => $user->isStaff(), 'setup' => $request->boolean('setup') && ! $this->steps->on($user) && ! $user->isStaff() ? $this->steps->start($user) : null, 'left' => count((array) $user->two_factor_codes)]);
    }

    /** The app has the secret when it can show a right code. */
    public function enable(Request $request)
    {
        // The admin panel has its own sign-in, so a second step here would promise staff something that is not there.
        abort_if($request->user()->isStaff() || $this->steps->on($request->user()), 403);
        $request->validate(['code' => 'required|string|max:20']);
        $codes = $this->steps->finish($request->user(), (string) $request->input('code'));
        if ($codes === null) {
            return redirect()->route('portal.security', ['setup' => 1])->withErrors(['code' => __('portal.second.wrong')]);
        }

        return redirect()->route('portal.security')->with(['status' => __('portal.second.is_on'), 'codes' => $codes]);
    }

    public function disable(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);
        $this->check($request);
        $this->steps->off($request->user());

        return redirect()->route('portal.security')->with('status', __('portal.second.is_off'));
    }

    public function endOthers(Request $request, OnlineTools $tools)
    {
        $this->steps->endOthers($request);
        $tools->signOut($request->user());

        return redirect()->route('portal.security')->with('status', __('portal.devices_ended'));
    }

    // ------------------------------------------------------------------ the page after the password

    public function ask(Request $request)
    {
        return $this->steps->due($request) ? view('site.auth.second-step') : redirect()->intended(route('account.dashboard'));
    }

    public function answer(Request $request)
    {
        $request->validate(['code' => 'required|string|max:20']);
        $this->check($request);
        $this->steps->pass($request->user(), $request->boolean('trust'));
        $request->session()->regenerate();

        return redirect()->intended(route('account.dashboard'));
    }

    /** Six wrong codes, then a wait of five minutes for this account, from wherever they come. */
    protected function check(Request $request): void
    {
        $key = 'second-step:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['code' => __('portal.second.wait')]);
        }
        if (! $this->steps->accept($request->user(), (string) $request->input('code'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['code' => __('portal.second.wrong')]);
        }
        RateLimiter::clear($key);
    }
}
