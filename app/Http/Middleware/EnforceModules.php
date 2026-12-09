<?php

namespace App\Http\Middleware;

use App\Support\Modules;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuses a route whose module or submodule the owner has turned off. Core routes always pass. */
class EnforceModules
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Modules::routeAllowed($request->route()?->getName() ?? '')) {
            abort(404);
        }

        return $next($request);
    }
}
