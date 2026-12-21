<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => Role::query()->firstOrCreate(
                ['slug' => UserRole::Learner->value],
                [
                    'name' => UserRole::Learner->label(),
                    'description' => UserRole::Learner->description(),
                ]
            )->id,
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'timezone' => 'UTC',
            'theme_preference' => 'system',
            'total_xp' => 0,
            'current_level' => 1,
            'leaderboard_opt_in' => false,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'role_id' => Role::query()->firstOrCreate(
                ['slug' => UserRole::Admin->value],
                [
                    'name' => UserRole::Admin->label(),
                    'description' => UserRole::Admin->description(),
                ]
            )->id,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (): array => [
            'email_verified_at' => null,
        ]);
    }
}
