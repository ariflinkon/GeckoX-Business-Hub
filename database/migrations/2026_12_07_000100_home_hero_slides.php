<?php

use App\Models\Page;
use App\Support\Content\HomeContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Homepage hero (ajl, 2026-12-02): no small line above the headline, and two slides (Studio, Technology)
 * that move right to left. Runs once; hero slides already added in Admin are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = Page::where('is_home', true)->first() ?? Page::where('slug', 'home')->first();
        if (! $home) {
            return;
        }
        $blocks = (array) $home->blocks;
        foreach ($blocks as $k => $block) {
            if (($block['type'] ?? null) === 'hero' && ($block['data']['style'] ?? null) === 'home') {
                unset($blocks[$k]['data']['eyebrow']);
                if (empty($block['data']['slides'])) {
                    $blocks[$k]['data']['slides'] = HomeContent::heroSlides();
                }
                break;
            }
        }
        $home->update(['blocks' => array_values($blocks)]);
    }
};
