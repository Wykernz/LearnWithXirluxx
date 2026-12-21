<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Module;
use App\Models\RoadmapStage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'roadmap_stage_id' => RoadmapStage::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'is_required' => true,
            'sort_order' => 1,
            'is_published' => true,
        ];
    }
}
