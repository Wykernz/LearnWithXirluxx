<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ApiCorrelationAndCors
{
    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = trim((string) $request->header('X-Correlation-Id'));
        if ($correlationId === '' || strlen($correlationId) > 64) {
            $correlationId = (string) Str::uuid();
        }

        $request->attributes->set('correlation_id', $correlationId);

        if ($request->isMethod('OPTIONS')) {
            $response = response()->noContent(204);
        } else {
            $response = $next($request);
        }

        $response->headers->set('X-Correlation-Id', $correlationId);

        $origin = $request->header('Origin');
        $allowedOrigins = (array) config('codequest_api.cors_origins', []);

        if (is_string($origin) && in_array($origin, $allowedOrigins, true)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Access-Control-Allow-Credentials', 'true');
            $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type, X-Correlation-Id, X-Idempotency-Key');
            $response->headers->set('Access-Control-Expose-Headers', 'X-Correlation-Id');
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }
}
