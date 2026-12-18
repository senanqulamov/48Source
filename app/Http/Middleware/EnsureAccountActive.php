<?php

namespace App\Http\Middleware;

use App\Services\AccountSecurity;
use App\Support\SecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out an account that was deactivated while it had a session, and applies the session rules of the
 * security policy: one session per person, no activity, the longest session and an expired password.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }
        if ($user->status !== 'active') {
            return $this->out($request, 'This account has been deactivated. Contact your administrator.');
        }
        $session = $request->session();
        if (SecurityPolicy::on('single_session') && $user->session_key && $session->get('session_key') !== $user->session_key) {
            return $this->out($request, 'You were signed out here because your account signed in on another device.');
        }
        $now = time();
        $idle = SecurityPolicy::int('idle_minutes');
        if ($idle > 0 && $session->has('seen_at') && $now - (int) $session->get('seen_at') > $idle * 60) {
            return $this->out($request, "You were signed out after {$idle} minutes without activity.");
        }
        $longest = SecurityPolicy::int('max_hours');
        if ($longest > 0 && $session->has('signed_in_at') && $now - (int) $session->get('signed_in_at') > $longest * 3600) {
            return $this->out($request, 'Your session reached the longest time allowed. Sign in again.');
        }
        $session->put('seen_at', $now);
        if (! $session->has('signed_in_at')) {
            $session->put('signed_in_at', $now);
        }
        if (AccountSecurity::passwordExpired($user) && ! $request->routeIs('password.expired', 'logout')) {
            return redirect()->route('password.expired');
        }

        return $next($request);
    }

    private function out(Request $request, string $why): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors(['email' => $why]);
    }
}
