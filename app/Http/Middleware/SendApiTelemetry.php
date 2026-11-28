<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class SendApiTelemetry
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $host = config('services.better_stack.ingest_host');
        $token = config('services.better_stack.source_token');
        $route = $request->route()?->getName();

        if (! is_string($host) || ! preg_match('/\A[a-z0-9-]+(?:\.[a-z0-9-]+)*\.betterstackdata\.com\z/i', $host)
            || ! is_string($token) || $token === '' || ! is_string($route)) {
            return;
        }

        try {
            $result = Http::withToken($token)
                ->connectTimeout(1)
                ->timeout(2)
                ->withoutRedirecting()
                ->post('https://'.$host.'/', [
                    'dt' => now()->toISOString(),
                    'message' => 'Sport Club API request',
                    'method' => $request->method(),
                    'route' => $route,
                    'status' => $response->getStatusCode(),
                ]);

            if (! $result->successful()) {
                Log::warning('Better Stack rechazó un registro de la API.', ['status' => $result->status()]);
            }
        } catch (ConnectionException) {
            Log::warning('No se pudo conectar con Better Stack para enviar un registro de la API.');
        }
    }
}
