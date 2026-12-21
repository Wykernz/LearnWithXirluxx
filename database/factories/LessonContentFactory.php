<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LessonStepType;
use App\Models\Lesson;
use App\Models\LessonContent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonContent>
 */
class LessonContentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'step_number' => 1,
            'step_type' => LessonStepType::Concept,
            'heading' => 'Concept Explained Simply',
            'content_markdown' => fake()->paragraph(),
            'code_snippet' => null,
            'code_language' => null,
            'line_explanations' => null,
            'expected_output' => null,
        ];
    }
}
