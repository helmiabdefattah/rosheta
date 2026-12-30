<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * The site sits behind Cloudflare, so the connecting address is one of its
 * servers, shared by strangers. Every per-address limit needs the visitor's own.
 *
 * shortcut: a request sent straight to the server can fake this header; close
 * that by letting only Cloudflare reach the web ports.
 */
class UseVisitorAddress
{
    public function handle(Request $request, Closure $next)
    {
        $ip = $request->header('CF-Connecting-IP');
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $ip);
        }

        return $next($request);
    }
}
