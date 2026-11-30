<?php

use App\Models\Page;
use App\Support\Content\HomeContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Homepage, second pass (ajl, 2026-11-30: "bring the tech vibe back, make the brand colours show"):
 * dark hero with code-built product previews, a bento grid of services, a side-by-side price list.
 * Replaces the homepage blocks once; later edits in Admin → Pages are not touched again.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = Page::where('is_home', true)->first() ?? Page::where('slug', 'home')->first();
        if (! $home) {
            return;
        }
        $seo = (array) ($home->seo ?? []);
        $seo['description'] = HomeContent::seo()['description'];
        $home->update(['blocks' => HomeContent::blocks(), 'seo' => $seo]);
    }
};
