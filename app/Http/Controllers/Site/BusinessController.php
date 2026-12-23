<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Services\OnlineTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** My account, Business: the one letterhead that every online tool prints on its papers. */
class BusinessController extends Controller
{
    public function show(Request $request)
    {
        return view('portal.business', ['profile' => BusinessProfile::of($request->user())]);
    }

    public function update(Request $request, OnlineTools $tools)
    {
        $data = $request->validate(array_map(fn (int $max) => "nullable|string|max:$max", BusinessProfile::TEXTS) + [
            'name' => 'required|string|max:190', 'email' => 'nullable|email|max:190',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=3000,max_height=3000', 'signature' => 'nullable|image|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=3000,max_height=3000',
            'remove_logo' => 'nullable|boolean', 'remove_signature' => 'nullable|boolean',
        ], [], array_map(fn (string $key) => __("portal.business.$key"), array_combine($keys = [...array_keys(BusinessProfile::TEXTS), ...BusinessProfile::PICTURES], $keys)));
        $profile = BusinessProfile::of($request->user());
        $profile->fill(array_intersect_key($data, BusinessProfile::TEXTS));
        foreach (BusinessProfile::PICTURES as $picture) {
            $old = $profile->{$picture.'_path'};
            if ($request->hasFile($picture)) {
                $file = $request->file($picture);
                $profile->{$picture.'_path'} = $file->storeAs('business/'.$request->user()->id, $picture.'-'.Str::random(12).'.'.$file->extension(), 'local');
            } elseif ($request->boolean("remove_$picture")) {
                $profile->{$picture.'_path'} = null;
            }
            if ($old !== null && $old !== $profile->{$picture.'_path'}) {
                Storage::disk('local')->delete($old);
            }
        }
        $profile->save();
        foreach (array_keys(array_filter((array) config('tools'), fn (array $tool) => $tool['branding'] ?? false)) as $code) {
            $tools->changed($code, $request->user());
        }

        return back()->with('status', __('portal.saved'));
    }

    /** The pictures are private, so only their owner sees them here. */
    public function picture(Request $request, string $picture)
    {
        $path = BusinessProfile::of($request->user())->{$picture.'_path'};
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
