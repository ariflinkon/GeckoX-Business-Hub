<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\OnlineTools;
use Illuminate\Http\Request;

/** Free preview of the tenders in the Tender tool. Titles, category, district and closing date are open; the rest needs an account. */
class TenderController extends Controller
{
    public const TOOL = 'geckox-tender';

    public function __construct(protected OnlineTools $tools) {}

    public function index(Request $request)
    {
        $filters = array_filter($request->validate([
            'q' => 'nullable|string|max:80', 'nature' => 'nullable|in:Works,Goods,Services', 'district' => 'nullable|string|max:40', 'page' => 'nullable|integer|between:1,500',
        ]), fn ($v) => $v !== null && $v !== '');
        $list = $this->tools->fetch(self::TOOL, 'site/tenders', $filters);

        // Every search is its own page, so these are not kept in the page cache; the answer itself is kept for a few minutes.
        return response()->view('site.tenders.index', compact('list', 'filters'))->header('X-No-Page-Cache', '1');
    }

    public function show(int $tender)
    {
        $data = $this->tools->fetch(self::TOOL, 'site/tenders/'.$tender);
        abort_unless($data, 404);

        return response()->view('site.tenders.show', ['tender' => $data['tender']])->header('X-No-Page-Cache', '1');
    }
}
