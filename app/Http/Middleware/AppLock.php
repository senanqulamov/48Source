<?php

namespace App\Http\Middleware;

use App\Support\License;
use App\Support\Lock;
use App\Support\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** When the application is locked, every page shows the lock screen and every action is refused - except for the owner. */
class AppLock
{
    public function handle(Request $request, Closure $next): Response
    {
        // The owner is never locked out - that is how the lock is lifted, from the control console inside the app.
        if ($request->user()?->isOwner()) {
            return $next($request);
        }
        $this->heartbeat();

        if (Lock::isLocked()) {
            if ($request->hasHeader('X-Livewire') || $request->expectsJson() || $request->ajax()) {
                abort(423, 'This workspace is paused.');
            }

            return response()->view('locked', ['reason' => Lock::reason()], 503);
        }

        return $next($request);
    }

    /** At most once per window, keep the license and the lock in step. */
    private function heartbeat(): void
    {
        if (! License::active()) {
            return;
        }
        $last = Setting::get('license.checked_at');
        $due = ! $last || now()->diffInMinutes(\Illuminate\Support\Carbon::parse($last)) >= config('license.check_minutes');
        if ($due) {
            Setting::set('license.checked_at', now()->toIso8601String());
            try {
                License::reconcile();
            } catch (\Throwable) {
            }
        }
    }
}
