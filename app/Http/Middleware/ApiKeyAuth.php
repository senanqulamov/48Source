<?php

namespace App\Http\Middleware;

use App\Services\IntegrationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Signs another system in with "Authorization: Bearer <key>". Usage: ->middleware('api.key') or 'api.key:write'. */
class ApiKeyAuth
{
    public function __construct(private IntegrationService $integrations) {}

    public function handle(Request $request, Closure $next, string $need = 'read'): Response
    {
        $key = $this->integrations->authenticate($request->bearerToken(), $request->ip());
        if (! $key) {
            return response()->json(['error' => 'unauthorized', 'message' => 'Send a valid API key as "Authorization: Bearer <key>".'], 401);
        }
        if ($need === 'write' && ! $key->can_write) {
            $this->integrations->logCall($key, $request->method().' /'.$request->path(), 'failed', 403, 'This key may only read.');

            return response()->json(['error' => 'forbidden', 'message' => 'This key may only read.'], 403);
        }
        $request->attributes->set('api_key', $key);

        return $next($request);
    }
}
