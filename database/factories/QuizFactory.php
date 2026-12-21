<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Module;
use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => ucfirst(fake()->words(3, true)).' Quiz',
            'description' => fake()->sentence(),
            'passing_score_percentage' => 70,
            'xp_reward' => 60,
            'is_published' => true,
        ];
    }
}
