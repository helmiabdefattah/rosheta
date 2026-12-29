<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only platform admins. "admin:laboratory" also lets lab staff in, for the few
 * admin pages labs share (their controllers scope everything to the lab).
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next, ?string $alsoAllow = null): Response
    {
        $user = $request->user();

        abort_unless(
            $user?->is_admin || ($alsoAllow === 'laboratory' && $user?->laboratory_id),
            403,
            app()->getLocale() === 'ar' ? 'هذه الصفحة خاصة بإدارة المنصة.' : 'This page is for platform administrators only.'
        );

        return $next($request);
    }
}
