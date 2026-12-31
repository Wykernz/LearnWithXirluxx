<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Api\JwtService;
use App\Services\Api\ProblemDetailsResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthTokenController extends Controller
{
    public function store(Request $request, JwtService $jwtService): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->with('role')
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return ProblemDetailsResponder::make(
                $request,
                401,
                'Invalid Credentials',
                'The provided email or password is incorrect.',
                'invalid-credentials',
            );
        }

        $issued = $jwtService->issueForUser($user);

        return response()->json([
            'data' => [
                ...$issued,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role?->slug ?? 'learner',
                    'total_xp' => $user->total_xp,
                    'current_level' => $user->current_level,
                    'timezone' => $user->timezone ?: 'UTC',
                ],
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('role');
        $activePath = $user->activeLearningPath();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->slug ?? 'learner',
                'total_xp' => $user->total_xp,
                'current_level' => $user->current_level,
                'timezone' => $user->timezone ?: 'UTC',
                'active_path' => $activePath ? [
                    'slug' => $activePath->slug,
                    'name' => $activePath->name,
                ] : null,
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }
}
