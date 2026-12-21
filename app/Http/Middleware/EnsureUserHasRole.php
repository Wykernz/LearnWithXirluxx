<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow access only when the authenticated user matches one of the given role slugs.
     *
     * Usage in routes: ->middleware('role:admin')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(Response::HTTP_FORBIDDEN, 'You must be signed in to access this area.');
        }

        $userRoleSlug = $user->role?->slug;

        if (! $userRoleSlug || ! in_array($userRoleSlug, $roles, true)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have permission to access this area.');
        }

        // Extra safety check ensures invalid role names cannot slip into route definitions.
        if (UserRole::tryFrom($userRoleSlug) === null) {
            abort(Response::HTTP_FORBIDDEN, 'Invalid account role configuration.');
        }

        return $next($request);
    }
}
