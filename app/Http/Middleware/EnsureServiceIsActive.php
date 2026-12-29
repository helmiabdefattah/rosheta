<?php

namespace App\Http\Middleware;

use App\Support\ServiceAvailability;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuses new requests for a service an administrator has not opened. */
class EnsureServiceIsActive
{
    /** Without a service name, the {type} of the route or form decides. */
    public function handle(Request $request, Closure $next, ?string $service = null): Response
    {
        $service ??= $request->route('type') ?? $request->input('type');
        $status = is_string($service) ? ServiceAvailability::status($service) : ServiceAvailability::ACTIVE;

        if ($status === ServiceAvailability::ACTIVE) {
            return $next($request);
        }

        $ar = app()->getLocale() === 'ar';
        $message = $status === ServiceAvailability::COMING_SOON
            ? ($ar ? 'هذه الخدمة ستتوفر قريبًا.' : 'This service is coming soon.')
            : ($ar ? 'هذه الخدمة غير متاحة حاليًا.' : 'This service is not available at the moment.');

        return $request->expectsJson() || $request->is('api/*')
            ? response()->json(['message' => $message, 'service_status' => $status], 403)
            : redirect()->route('client.dashboard')->with('error', $message);
    }
}
