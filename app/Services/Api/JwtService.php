<?php

declare(strict_types=1);

namespace App\Services\Api;

use App\Models\User;
use RuntimeException;

class JwtService
{
    /**
     * Issue a short-lived HS256 JWT consumable by Laravel, Next.js, Express, and ASP.NET Core.
     */
    public function issueForUser(User $user): array
    {
        $secret = $this->requireSecret();
        $ttlSeconds = max(60, (int) config('codequest_api.jwt_ttl_minutes', 60) * 60);
        $now = time();

        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $payload = $this->base64UrlEncode(json_encode([
            'iss' => (string) config('codequest_api.jwt_issuer', 'codequest-laravel'),
            'aud' => (string) config('codequest_api.jwt_audience', 'codequest-services'),
            'sub' => (string) $user->id,
            'role' => $user->role?->slug ?? 'learner',
            'tz' => $user->timezone ?: 'UTC',
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ], JSON_THROW_ON_ERROR));

        $signature = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $secret, true));

        return [
            'token' => "{$header}.{$payload}.{$signature}",
            'token_type' => 'Bearer',
            'expires_in' => $ttlSeconds,
        ];
    }

    /**
     * Verify signature, expiration, issuer, and audience in constant time.
     *
     * @return ?array<string, mixed>
     */
    public function verify(string $token): ?array
    {
        $secret = (string) config('codequest_api.jwt_secret', '');
        if ($secret === '') {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = $this->base64UrlEncode(hash_hmac('sha256', "{$headerB64}.{$payloadB64}", $secret, true));

        if (! hash_equals($expectedSig, $sigB64)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (! is_array($payload)) {
            return null;
        }

        $now = time();
        if (($payload['exp'] ?? 0) <= $now) {
            return null;
        }

        if (($payload['iss'] ?? null) !== (string) config('codequest_api.jwt_issuer', 'codequest-laravel')) {
            return null;
        }

        if (($payload['aud'] ?? null) !== (string) config('codequest_api.jwt_audience', 'codequest-services')) {
            return null;
        }

        return $payload;
    }

    private function requireSecret(): string
    {
        $secret = (string) config('codequest_api.jwt_secret', '');
        if ($secret === '') {
            throw new RuntimeException('CODEQUEST_JWT_SECRET is not configured.');
        }

        return $secret;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode(strtr($data, '-_', '+/'), true) ?: '';
    }
}
