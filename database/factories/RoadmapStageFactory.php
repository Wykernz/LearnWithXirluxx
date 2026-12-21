<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\LearningPath;
use App\Models\RoadmapStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoadmapStage>
 */
class RoadmapStageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $stageNumber = fake()->numberBetween(1, 8);

        return [
            'learning_path_id' => LearningPath::factory(),
            'stage_number' => $stageNumber,
            'slug' => 'level-'.$stageNumber.'-'.fake()->unique()->slug(2),
            'title' => 'Level '.$stageNumber.' Stage',
            'description' => fake()->sentence(),
            'sort_order' => $stageNumber,
            'is_published' => true,
        ];
    }
}
