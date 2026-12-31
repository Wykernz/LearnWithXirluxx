<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\RoadmapStage;
use App\Services\Learning\SweTopicContentBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SweFundamentalsRoadmapSeeder extends Seeder
{
    public function run(): void
    {
        $builder = app(SweTopicContentBuilder::class);

        $path = LearningPath::query()->updateOrCreate(
            ['slug' => 'essential-swe-fundamentals'],
            [
                'name' => 'Essential Software Engineering Fundamentals',
                'language' => 'PHP / JavaScript / SQL',
                'framework' => 'Laravel / React / PostgreSQL',
                'tagline' => 'Master 6 levels, 15 modules, and 155 core software engineering topics with mastery-based grading.',
                'description' => 'A structured, industry-grade computer science and software engineering curriculum covering programming foundations, DSA, OOP, databases, architecture, testing, networking, OS, security, Git, DevOps, performance, AI-assisted engineering, and real-world project delivery.',
                'icon' => 'compass',
                'estimated_weeks' => 24,
                'sort_order' => 5,
                'is_published' => true,
            ],
        );

        $stages = [
            require database_path('data/swe/level_1_foundations.php'),
            require database_path('data/swe/level_2_core_cs.php'),
            require database_path('data/swe/level_3_software_engineering.php'),
            require database_path('data/swe/level_4_professional_dev.php'),
            ...require database_path('data/swe/level_5_6_ai_and_projects.php'),
        ];

        foreach ($stages as $stageData) {
            $stage = RoadmapStage::query()->updateOrCreate(
                [
                    'learning_path_id' => $path->id,
                    'stage_number' => $stageData['stage_number'],
                ],
                [
                    'slug' => $stageData['slug'],
                    'title' => $stageData['title'],
                    'description' => $stageData['description'],
                    'sort_order' => $stageData['stage_number'],
                    'is_published' => true,
                ],
            );

            foreach ($stageData['modules'] as $moduleIndex => $moduleData) {
                $module = Module::query()->updateOrCreate(
                    [
                        'roadmap_stage_id' => $stage->id,
                        'slug' => $moduleData['slug'],
                    ],
                    [
                        'title' => $moduleData['title'],
                        'description' => $moduleData['description'],
                        'is_required' => true,
                        'sort_order' => $moduleIndex + 1,
                        'is_published' => true,
                    ],
                );

                $previousLesson = null;
                $topics = $moduleData['topics'];

                foreach ($topics as $topicIndex => $topic) {
                    $topicSlug = "swe-m{$moduleData['number']}-".Str::slug($topic['title']);
                    $objectives = [
                        "[MUST KNOW] Explain what {$topic['title']} is and why engineers need it",
                        '[SHOULD KNOW] Apply clean patterns and identify real-world system usage',
                        '[ADVANCED] Evaluate key trade-offs before using it in production',
                    ];

                    $lesson = Lesson::query()->updateOrCreate(
                        ['slug' => $topicSlug],
                        [
                            'module_id' => $module->id,
                            'title' => $topic['title'],
                            'summary' => Str::limit($topic['core'], 280),
                            'learning_objectives' => $objectives,
                            'estimated_minutes' => 15,
                            'is_required' => true,
                            'sort_order' => $topicIndex + 1,
                            'is_published' => true,
                        ],
                    );

                    foreach ($builder->buildSteps($moduleData['title'], $topic) as $step) {
                        LessonContent::query()->updateOrCreate(
                            [
                                'lesson_id' => $lesson->id,
                                'step_number' => $step['step_number'],
                            ],
                            [
                                'step_type' => $step['step_type'],
                                'heading' => $step['heading'],
                                'content_markdown' => $step['content_markdown'],
                                'code_snippet' => $step['code_snippet'],
                                'code_language' => $step['code_language'],
                                'line_explanations' => $step['line_explanations'],
                                'expected_output' => $step['expected_output'],
                            ],
                        );
                    }

                    // Keep prerequisite progression clean within each module.
                    if ($previousLesson !== null) {
                        $lesson->prerequisites()->sync([$previousLesson->id]);
                    } else {
                        $lesson->prerequisites()->sync([]);
                    }

                    $previousLesson = $lesson;
                }

                $this->seedModuleCheckpointQuiz($module, $moduleData);
            }
        }
    }

    /**
     * @param  array{number: int, slug: string, title: string, topics: list<array<string, mixed>>}  $moduleData
     */
    private function seedModuleCheckpointQuiz(Module $module, array $moduleData): void
    {
        $quiz = Quiz::query()->updateOrCreate(
            ['slug' => "{$moduleData['slug']}-mastery-check"],
            [
                'module_id' => $module->id,
                'title' => "{$moduleData['title']} — Mastery Checkpoint",
                'description' => 'Verify your mastery across core concepts in this module (80%+ to advance; <70% triggers re-teaching).',
                'passing_score_percentage' => 80,
                'xp_reward' => 60,
                'is_published' => true,
            ],
        );

        $sampleTopics = array_slice($moduleData['topics'], 0, 3);
        $quiz->questions()->delete();

        foreach ($sampleTopics as $index => $topic) {
            $title = (string) $topic['title'];
            $core = (string) $topic['core'];

            QuizQuestion::query()->create([
                'quiz_id' => $quiz->id,
                'question_text' => "Which statement best defines \"{$title}\"?",
                'code_snippet' => null,
                'code_language' => null,
                'options' => [
                    $core,
                    "A styling-only CSS rule used solely for changing button colors related to {$title}.",
                    "A deprecated syntax pattern that engineers never use in production for {$title}.",
                    "A hardware-only firmware instruction unrelated to {$title}.",
                ],
                'correct_option_index' => 0,
                'explanation' => "{$title}: {$core}",
                'sort_order' => $index + 1,
            ]);
        }
    }
}
