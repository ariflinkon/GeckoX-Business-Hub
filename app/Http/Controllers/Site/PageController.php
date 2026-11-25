<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;

class PageController extends Controller
{
    public function home()
    {
        $page = Page::published()->where('is_home', true)->first() ?? Page::published()->where('slug', 'home')->first();
        abort_unless($page, 404);

        return view('site.page', compact('page'));
    }

    public function show(string $slug)
    {
        $page = Page::where('slug', trim($slug, '/'))->first();
        abort_unless($page && ($page->status === 'published' || auth()->user()?->isStaff()), 404);
        if ($page->is_home) {
            return redirect('/', 301);
        }

        return view('site.page', compact('page'));
    }
}
