<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Work inside one page (typing in a form, pressing its buttons) counts as activity for the "no activity" rule. */
class KeepSessionSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasHeader('X-Livewire') && $request->hasSession() && $request->session()->has('seen_at') && $request->user()) {
            $request->session()->put('seen_at', time());
        }

        return $next($request);
    }
}
