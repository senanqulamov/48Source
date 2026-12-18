<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Work inside one page (typing in a form, pressing its buttons) counts as activity for the "no activity" rule.
 * A page that only asks for news by itself (the messenger looking for new messages) does not: an open tab
 * that nobody touches still signs out. The same activity feeds "active now" next to a name.
 */
class KeepSessionSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->hasSession() ? $request->user() : null;
        if ($user && ! $this->asksByItself($request)) {
            if ($request->hasHeader('X-Livewire') && $request->session()->has('seen_at')) {
                $request->session()->put('seen_at', time());
            }
            // The raw value: some pages load the account with a few columns only.
            $last = $user->getAttributes()['last_seen_at'] ?? null;
            if ($last === null || strtotime((string) $last) < time() - 120) {
                DB::table('users')->where('id', $user->getKey())->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subMinutes(2)))->update(['last_seen_at' => now()]);
            }
        }

        return $next($request);
    }

    private function asksByItself(Request $request): bool
    {
        if (! $request->hasHeader('X-Livewire')) {
            return false;
        }
        $calls = collect((array) $request->input('components', []))->flatMap(fn ($c) => (array) ($c['calls'] ?? []))->pluck('method');

        return $calls->isNotEmpty() && $calls->every(fn ($m) => $m === 'pulse');
    }
}
