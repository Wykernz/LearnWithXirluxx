<?php

declare(strict_types=1);

namespace App\Services\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProblemDetailsResponder
{
    /**
     * Build an RFC 9457 ProblemDetails JSON response with correlation tracing.
     *
     * @param  array<string, list<string>>|null  $errors
     */
    public static function make(
        Request $request,
        int $status,
        string $title,
        string $detail,
        string $typeSlug = 'error',
        ?array $errors = null,
    ): JsonResponse {
        $correlationId = (string) ($request->attributes->get('correlation_id') ?? $request->header('X-Correlation-Id') ?? '');

        $body = [
            'type' => "https://codequest.local/errors/{$typeSlug}",
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'correlation_id' => $correlationId,
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status, [
            'Content-Type' => 'application/problem+json',
            'X-Correlation-Id' => $correlationId,
        ]);
    }
}
