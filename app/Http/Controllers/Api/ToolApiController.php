<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OnlineTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Signed calls from an online tool: swap a sign-in code for the account, and re-read a customer's access. */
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
        return response()->json(['ok' => true, 'exists' => $user !== null, 'admin' => $user?->role === 'admin', 'access' => $user === null ? null : $tools->access($tool, $user)]);
    }
}
