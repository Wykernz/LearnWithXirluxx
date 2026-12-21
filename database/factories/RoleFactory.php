<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(1),
            'name' => fake()->unique()->words(2, true),
            'description' => fake()->sentence(),
        ];
    }

    public function learner(): static
    {
        return $this->state(fn (): array => [
            'slug' => UserRole::Learner->value,
            'name' => UserRole::Learner->label(),
            'description' => UserRole::Learner->description(),
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (): array => [
            'slug' => UserRole::Admin->value,
            'name' => UserRole::Admin->label(),
            'description' => UserRole::Admin->description(),
        ]);
    }
}
