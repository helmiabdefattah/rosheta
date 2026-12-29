<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ends the session of a staff account that was deactivated while signed in. */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::user()?->isSuspended()) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'email' => app()->getLocale() === 'ar'
                ? 'حسابك غير مفعّل. يرجى التواصل مع الإدارة لتفعيل الحساب.'
                : 'Your account is not active. Please contact the administration to activate it.',
        ]);
    }
}
