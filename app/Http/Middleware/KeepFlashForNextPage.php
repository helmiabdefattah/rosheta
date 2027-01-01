<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages poll for notifications and chat. A poll landing between a rejected form
 * and the page reload used up the one-time errors, and the user saw none.
 */
class KeepFlashForNextPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->expectsJson()) {
            $request->session()->reflash();
        }

        return $next($request);
    }
}
