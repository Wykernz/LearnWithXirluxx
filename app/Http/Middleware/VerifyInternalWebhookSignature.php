<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Api\ProblemDetailsResponder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyInternalWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('codequest_api.webhook_secret', '');
        if ($secret === '') {
            return ProblemDetailsResponder::make(
                $request,
                503,
                'Webhook Verification Disabled',
                'Internal webhook secret is not configured on this server.',
                'webhook-unconfigured',
            );
        }

        $provided = (string) $request->header('X-CodeQuest-Signature', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($provided === '' || ! hash_equals($expected, $provided)) {
            return ProblemDetailsResponder::make(
                $request,
                403,
                'Invalid Signature',
                'Webhook HMAC signature verification failed.',
                'invalid-signature',
            );
        }

        $idempotencyKey = trim((string) $request->header('X-Idempotency-Key', ''));
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 120) {
            return ProblemDetailsResponder::make(
                $request,
                422,
                'Missing Idempotency Key',
                'Provide a valid X-Idempotency-Key header (1-120 characters).',
                'missing-idempotency-key',
            );
        }

        $request->attributes->set('idempotency_key', $idempotencyKey);

        return $next($request);
    }
}
