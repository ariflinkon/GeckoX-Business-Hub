<?php

use App\Models\Page;
use App\Support\Content\HomeContent;
use Illuminate\Database\Migrations\Migration;

/**
 * Homepage after Brain Station 23's layout (ajl, 2026-12-02): two hero slides (Studio, Technology) with no small
 * line above the headline; services as soft cards with icon tiles; products as a two-column list on deep green; the
 * process as a centred path, steps left and right; case studies one at a time with the clients as tabs, after the process.
 * Runs once on the live page. Text written in Admin is kept; only the layout settings, the new hero slides
 * and the order change.
 */
return new class extends Migration
{
    public function up(): void
    {
        $home = Page::where('is_home', true)->first() ?? Page::where('slug', 'home')->first();
        if (! $home) {
            return;
        }
        $fresh = collect(HomeContent::blocks())->keyBy('type');
        $blocks = collect((array) $home->blocks)->map(function (array $b) use ($fresh) {
            $data = (array) ($b['data'] ?? []);
            switch ($b['type'] ?? null) {
                case 'hero':
                    if (($data['style'] ?? null) === 'home') {
                        unset($data['eyebrow']);
                        if (empty($data['slides'])) {
                            $data['slides'] = HomeContent::heroSlides();
                        }
                    }
                    break;
                case 'logos':
                    $data['heading'] = $fresh['logos']['data']['heading'];
                    break;
                case 'services':
                    unset($data['eyebrow']);
                    $data = array_merge($data, ['heading' => $fresh['services']['data']['heading'], 'style' => 'tiles', 'limit' => 6]);
                    break;
                case 'products':
                    $data = array_merge($data, ['style' => 'list', 'limit' => 6]);
                    break;
                case 'steps':
                    $data['style'] = 'path';
                    break;
                case 'projects':
                    $data = array_merge($data, ['style' => 'tabs', 'limit' => 4]);
                    unset($data['background']);
                    break;
            }
            $b['data'] = $data;

            return $b;
        });
        $order = ['hero', 'logos', 'services', 'products', 'compare', 'steps', 'projects', 'testimonials'];
        $sorted = $blocks->sortBy(fn ($b, $i) => [array_search($b['type'] ?? '', $order, true) === false ? 99 : array_search($b['type'], $order, true), $i])->values();
        $home->update(['blocks' => $sorted->all()]);
    }
};
