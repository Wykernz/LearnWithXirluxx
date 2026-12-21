<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LearningPath;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LearningPath>
 */
class LearningPathFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name),
            'name' => ucwords($name),
            'language' => 'PHP',
            'framework' => 'Laravel',
            'tagline' => fake()->sentence(8),
            'description' => fake()->paragraph(),
            'icon' => 'code-2',
            'estimated_weeks' => 16,
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
