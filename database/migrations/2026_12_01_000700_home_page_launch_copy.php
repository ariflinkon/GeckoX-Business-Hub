<?php

use App\Models\Page;
use App\Support\Content\HomeContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Homepage redesign and final launch copy (ajl, 2026-11-30: "rewrite everything as the final version").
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
