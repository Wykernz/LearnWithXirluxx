<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LessonProgressStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::query()
            ->with('role')
            ->withCount([
                'lessonProgress as completed_lessons_count' => fn ($q) => $q->where('status', LessonProgressStatus::Completed->value),
            ])
            ->latest()
            ->get();

        $roles = Role::query()->orderBy('id')->get();

        return view('admin.users', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_slug' => ['required', 'string', Rule::in(array_map(fn (UserRole $r): string => $r->value, UserRole::cases()))],
        ]);

        $targetRole = Role::query()->where('slug', $validated['role_slug'])->firstOrFail();

        // Protect against locking out the last remaining administrator.
        if ($user->isAdmin() && $targetRole->slug !== UserRole::Admin->value) {
            $adminCount = User::query()
                ->whereHas('role', fn ($q) => $q->where('slug', UserRole::Admin->value))
                ->count();

            if ($adminCount <= 1) {
                return back()->withErrors([
                    'role_slug' => 'Cannot demote the last remaining administrator account.',
                ]);
            }
        }

        $user->role()->associate($targetRole);
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Updated {$user->name}'s role to {$targetRole->name}.");
    }
}
