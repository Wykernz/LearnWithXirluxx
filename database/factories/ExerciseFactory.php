<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ExecutionMode;
use App\Enums\ExerciseDifficulty;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => ucfirst(fake()->words(4, true)),
            'type' => ExerciseType::PredictOutput,
            'execution_mode' => ExecutionMode::Deterministic,
            'difficulty' => ExerciseDifficulty::Beginner,
            'learning_objective' => fake()->sentence(8),
            'problem_description' => fake()->paragraph(),
            'starter_code' => null,
            'code_language' => 'php',
            'expected_behavior' => fake()->sentence(),
            'example_input' => null,
            'example_output' => 'Hello',
            'options' => null,
            'hints' => [
                'Read the example carefully from top to bottom.',
                'Check the exact text inside the quotes.',
            ],
            'explanation' => fake()->paragraph(),
            'xp_reward' => 25,
            'is_required' => true,
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
