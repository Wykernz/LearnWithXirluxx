<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'module_id' => Module::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => ucfirst(fake()->words(4, true)),
            'summary' => fake()->sentence(12),
            'learning_objectives' => [
                'Understand the core concept in plain language',
                'Read and explain a working code example line by line',
                'Recognize and fix common beginner mistakes',
            ],
            'estimated_minutes' => 15,
            'is_required' => true,
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
