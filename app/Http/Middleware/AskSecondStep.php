<?php

namespace App\Http\Middleware;

use App\Services\Account\SecondStep;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Holds back a signed-in visitor whose account asks for a code, until they gave it. Touches nobody else. */
class AskSecondStep
{
    public function __construct(private SecondStep $steps) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('second-step*', 'logout', 'tools.close') || ! $this->steps->due($request)) {
            return $next($request);
        }

        return $request->expectsJson() ? abort(403, 'A second step is needed.') : redirect()->guest(route('second-step'));
    }
}
