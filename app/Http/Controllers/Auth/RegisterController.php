<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'timezones' => config('codequest.common_timezones'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated): User {
            $learnerRole = Role::query()->firstOrCreate(
                ['slug' => UserRole::Learner->value],
                [
                    'name' => UserRole::Learner->label(),
                    'description' => UserRole::Learner->description(),
                ]
            );

            $user = new User([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'timezone' => $validated['timezone'],
                'theme_preference' => 'system',
                'leaderboard_opt_in' => false,
            ]);

            // Assign role explicitly rather than accepting role_id from request input.
            $user->role()->associate($learnerRole);
            $user->forceFill([
                'total_xp' => 0,
                'current_level' => 1,
            ])->save();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'Welcome to Xirluxxkodo! Your learner account is ready.');
    }
}
