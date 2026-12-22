<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Support\Facades\Storage;

/** Sends the newest published app of an online tool, from private storage or as a link to the store page. */
class AppDownloadController extends Controller
{
    public function __invoke(string $product, string $platform)
    {
        $release = AppRelease::query()->published()->where(['product_code' => $product, 'platform' => $platform, 'channel' => 'stable'])->orderByDesc('build')->firstOrFail();
        if ($release->url === null) {
            abort_unless(Storage::disk('local')->exists($release->file), 404);
        }
        AppRelease::query()->whereKey($release->id)->increment('downloads');
        $headers = ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex'];

        return $release->url !== null ? redirect()->away($release->url)->withHeaders($headers)
            : Storage::disk('local')->download($release->file, $release->fileName(), $headers + ['X-Checksum-Sha256' => $release->sha256]);
    }
}
