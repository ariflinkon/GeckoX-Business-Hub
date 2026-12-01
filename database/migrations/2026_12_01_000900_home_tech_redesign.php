<?php

use App\Models\Page;
use App\Support\Content\HomeContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Homepage, final structure (ajl, 2026-11-30): light by default with a dark mode switch, open layouts,
 * services price list, portfolio, client logos and testimonials (all managed in Admin), "see all" links.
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
