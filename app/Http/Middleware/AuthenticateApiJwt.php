<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Api\JwtService;
use App\Services\Api\ProblemDetailsResponder;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiJwt
{
    public function __construct(
        private readonly JwtService $jwtService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = (string) $request->header('Authorization', '');
        if (! str_starts_with($authHeader, 'Bearer ')) {
            return ProblemDetailsResponder::make(
                $request,
                401,
                'Unauthenticated',
                'Missing or malformed Bearer token.',
                'unauthenticated',
            );
        }

        $token = trim(substr($authHeader, 7));
        $claims = $this->jwtService->verify($token);

        if ($claims === null || ! isset($claims['sub'])) {
            return ProblemDetailsResponder::make(
                $request,
                401,
                'Invalid Token',
                'Bearer token is invalid or expired.',
                'invalid-token',
            );
        }

        $user = User::query()->with('role')->find((int) $claims['sub']);
        if (! $user) {
            return ProblemDetailsResponder::make(
                $request,
                401,
                'Unauthenticated',
                'Token subject does not exist.',
                'unauthenticated',
            );
        }

        Auth::setUser($user);
        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }
}
