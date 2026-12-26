<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Models\BusinessProfile;
use App\Models\Coupon;
use App\Models\License;
use App\Models\Product;
use App\Models\User;
use App\Services\LicenseSync;
use App\Services\OnlineTools;
use App\Services\StoreApi;
use App\Services\StoreApiException;
use App\Services\ToolMessages;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Signed calls from an online tool: swap a sign-in code for the account, re-read a customer's access, app devices and releases. */
class ToolApiController extends Controller
{
    public function session(Request $request, string $tool, OnlineTools $tools): JsonResponse
    {
        abort_unless($tools->verify($tool, $request), 401);
        $account = $tools->redeem($tool, (string) $request->json('code'));

        return $account === null ? response()->json(['ok' => false, 'error' => 'code'], 422) : response()->json(['ok' => true] + $account);
    }

    public function access(Request $request, string $tool, OnlineTools $tools): JsonResponse
    {
        abort_unless($tools->verify($tool, $request), 401);
        $user = User::find((int) $request->json('user'));

        // A deleted account has no access any more.
        return response()->json(['ok' => true, 'exists' => $user !== null, 'admin' => $user?->role === 'admin', 'access' => $user === null ? null : $tools->access($tool, $user)] + ($user === null ? [] : $tools->licenses($tool, $user)));
    }

    /** The letterhead the customer filled in under My account, Business. */
    public function branding(Request $request, string $tool, OnlineTools $tools): JsonResponse
    {
        abort_unless($tools->verify($tool, $request) && config("tools.$tool.branding"), 401);
        $user = User::find((int) $request->json('user'));

        return $user === null ? response()->json(['ok' => false, 'error' => 'user'], 422) : response()->json(['ok' => true, 'branding' => BusinessProfile::of($user)->letterhead()]);
    }

    /**
     * Two shops know each other and the new one has bought: both get a coupon that only they can use, once, for this product.
     * Asked again for the same two it gives the same codes, so a lost answer costs nothing.
     */
    public function referral(Request $request, string $tool, OnlineTools $tools): JsonResponse
    {
        abort_unless($tools->verify($tool, $request) && config("tools.$tool.referral"), 401);
        $data = Validator::make($request->json()->all(), ['from' => 'required|integer|exists:users,id', 'friend' => 'required|integer|different:from|exists:users,id', 'percent' => ['required', 'integer', 'between:1,'.config("tools.$tool.referral")]])->validate();
        $product = Product::where('license_product_code', $tool)->firstOrFail();
        $codes = [];
        foreach (['from', 'friend'] as $who) {
            $mark = "Referral in $tool: account {$data['from']} brought {$data['friend']}, for the ".($who === 'from' ? 'first' : 'second');
            $codes[$who] = (Coupon::firstWhere('description', $mark) ?? Coupon::create(['code' => 'REF'.strtoupper(Str::random(8)), 'description' => $mark, 'type' => 'percent', 'value' => $data['percent'], 'product_ids' => [$product->id],
                'customers' => 'listed', 'user_ids' => [$data[$who]], 'max_uses' => 1, 'per_customer_limit' => 1, 'ends_at' => now()->addYear(), 'is_active' => true]))->code;
        }

        return response()->json(['ok' => true, 'coupons' => $codes]);
    }

    /** A phone or desktop app takes a slot of the owner's licence. */
    public function device(Request $request, string $tool, OnlineTools $tools, StoreApi $store, LicenseSync $sync): JsonResponse
    {
        return $this->onLicense($request, $tool, $tools, $sync, fn (User $user, License $license) => $store->registerDevice($user, $license->license_id, [
            'device_id' => (string) $request->json('device_id'), 'public_key' => (string) $request->json('public_key'), 'platform' => (string) $request->json('platform'),
            'name' => mb_substr((string) $request->json('name'), 0, 120), 'app_version' => mb_substr((string) $request->json('app_version'), 0, 20),
        ]));
    }

    public function signOutDevice(Request $request, string $tool, OnlineTools $tools, StoreApi $store, LicenseSync $sync): JsonResponse
    {
        return $this->onLicense($request, $tool, $tools, $sync, fn (User $user, License $license) => $store->signOutDevice($user, $license->license_id, (int) $request->json('device')));
    }

    /** The owner frees a slot. The License Panel limits how often. */
    public function releaseDevice(Request $request, string $tool, OnlineTools $tools, StoreApi $store, LicenseSync $sync): JsonResponse
    {
        return $this->onLicense($request, $tool, $tools, $sync, fn (User $user, License $license) => $store->releaseDevice($user, $license->license_id, (int) $request->json('device')));
    }

    /** The newest published app of each platform. */
    public function releases(Request $request, string $tool, OnlineTools $tools): JsonResponse
    {
        abort_unless($tools->verify($tool, $request), 401);
        $releases = AppRelease::query()->published()->where('product_code', $tool)->where('channel', 'stable')->orderByDesc('build')->get()->unique('platform');

        return response()->json(['ok' => true, 'releases' => (object) $releases->mapWithKeys(fn (AppRelease $r) => [$r->platform => $r->summary()])->all()]);
    }

    /** Bills, receipts and reminders of the tool's customers, through this website's phones, WhatsApp numbers and mail. */
    public function messages(Request $request, string $tool, OnlineTools $tools, ToolMessages $messages): JsonResponse
    {
        abort_unless($tools->verify($tool, $request) && config("tools.$tool.messages"), 401);
        $data = Validator::make($request->json()->all(), [
            'user' => ['required', 'integer'], 'license' => ['required', 'string', 'max:40'], 'messages' => ['required', 'array', 'list', 'min:1', 'max:'.ToolMessages::MOST],
            'messages.*.id' => ['required', 'uuid', 'distinct:ignore_case'], 'messages.*.channel' => ['required', Rule::in(ToolMessages::CHANNELS)], 'messages.*.to' => ['required', 'string', 'max:190'],
            'messages.*.subject' => ['nullable', 'string', 'max:150'], 'messages.*.body' => ['required', 'string', 'max:1500'],
            'messages.*.code' => ['nullable', 'boolean'],
        ])->validate();
        $user = User::find($data['user']);
        $license = $user === null ? null : $messages->license($tool, $user, $data['license']);
        if ($license === null) {
            return response()->json(['ok' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'No running licence of this customer.']], 404);
        }

        return response()->json(['ok' => true, 'messages' => $messages->send($tool, $user, $license, $data['messages'])]);
    }

    public function messageStatus(Request $request, string $tool, OnlineTools $tools, ToolMessages $messages): JsonResponse
    {
        abort_unless($tools->verify($tool, $request) && config("tools.$tool.messages"), 401);
        $data = Validator::make($request->json()->all(), ['user' => ['required', 'integer'], 'ids' => ['required', 'array', 'list', 'max:200'], 'ids.*' => ['uuid']])->validate();
        $user = User::find($data['user']);

        return response()->json(['ok' => true, 'messages' => $user === null ? [] : $messages->states($tool, $user, array_map(strtolower(...), $data['ids']))]);
    }

    /** Runs a License Panel call on a licence, after checking that it belongs to this customer and this tool. */
    protected function onLicense(Request $request, string $tool, OnlineTools $tools, LicenseSync $sync, Closure $do): JsonResponse
    {
        abort_unless($tools->verify($tool, $request) && config("tools.$tool.apps"), 401);
        $user = User::find((int) $request->json('user'));
        $license = $user === null ? null : License::query()->where('user_id', $user->id)->where('product_code', $tool)->where('license_id', (string) $request->json('license'))->first();
        if ($license === null) {
            return response()->json(['ok' => false, 'error' => ['code' => 'NOT_FOUND', 'message' => 'No such licence for this customer.']], 404);
        }
        try {
            $answer = $do($user, $license);
        } catch (StoreApiException $e) {
            return response()->json(['ok' => false, 'error' => ['code' => $e->errorCode, 'message' => $e->getMessage()] + $e->details], $e->status >= 400 ? $e->status : 503);
        }
        $sync->store($user, $answer['license']);

        return response()->json(['ok' => true, 'device' => $answer['device'] ?? null, 'devices' => $answer['license']['devices'] ?? [], 'releases_left' => $answer['releases_left'] ?? null]);
    }
}
