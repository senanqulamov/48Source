<?php

namespace App\Http\Middleware;

use App\Support\UserTime;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows times in the zone of the browser in use. The browser reports its zone
 * (prefs.timezone); it is kept on the user, or in the session for visitors.
 * Until then the fallback zone (Asia/Baku) is used. The database stays on UTC.
 */
class SetTimezone
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $visit = $request->hasSession() ? $request->session()->get('timezone') : null;

        UserTime::set($user ? UserTime::of($user) : (UserTime::valid($visit) ? $visit : UserTime::of(null)));

        try {
            return $next($request);
        } finally {
            UserTime::forget();
        }
    }
}
