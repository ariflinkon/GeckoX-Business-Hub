<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Livewire refuses every file over 12 MB before a form sees it. An app file is larger, and only administrators upload those. */
class AllowLargeAdminUploads
{
    public const RULES = ['required', 'file', 'max:524288'];

    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->isAdmin()) {
            config(['livewire.temporary_file_upload.rules' => self::RULES]);
        }

        return $next($request);
    }
}
