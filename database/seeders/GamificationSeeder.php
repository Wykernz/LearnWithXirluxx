<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\DailyMission;
use Illuminate\Database\Seeder;

class GamificationSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            [
                'slug' => 'first-lesson',
                'title' => 'First Lesson',
                'description' => 'Completed your very first structured 12-step lesson.',
                'icon' => 'book-open-check',
                'badge_variant' => 'accent',
                'criteria_type' => 'lessons_completed',
                'criteria_target' => 1,
                'xp_bonus' => 25,
                'sort_order' => 1,
            ],
            [
                'slug' => 'first-coding-challenge',
                'title' => 'First Coding Challenge',
                'description' => 'Solved your first interactive coding exercise.',
                'icon' => 'code-2',
                'badge_variant' => 'accent',
                'criteria_type' => 'exercises_passed',
                'criteria_target' => 1,
                'xp_bonus' => 25,
                'sort_order' => 2,
            ],
            [
                'slug' => 'php-beginner',
                'title' => 'Fundamentals Builder',
                'description' => 'Completed 3 structured lessons on your roadmap.',
                'icon' => 'layers',
                'badge_variant' => 'success',
                'criteria_type' => 'lessons_completed',
                'criteria_target' => 3,
                'xp_bonus' => 50,
                'sort_order' => 3,
            ],
            [
                'slug' => 'debugging-apprentice',
                'title' => 'Debugging Apprentice',
                'description' => 'Solved 3 interactive coding exercises.',
                'icon' => 'bug',
                'badge_variant' => 'xp',
                'criteria_type' => 'exercises_passed',
                'criteria_target' => 3,
                'xp_bonus' => 50,
                'sort_order' => 4,
            ],
            [
                'slug' => 'knowledge-verified',
                'title' => 'Knowledge Verified',
                'description' => 'Passed your first module knowledge assessment quiz.',
                'icon' => 'shield-check',
                'badge_variant' => 'success',
                'criteria_type' => 'quizzes_passed',
                'criteria_target' => 1,
                'xp_bonus' => 50,
                'sort_order' => 5,
            ],
            [
                'slug' => 'dedicated-reviewer',
                'title' => 'Dedicated Reviewer',
                'description' => 'Reviewed a completed lesson to reinforce long-term memory.',
                'icon' => 'rotate-ccw',
                'badge_variant' => 'neutral',
                'criteria_type' => 'reviews_completed',
                'criteria_target' => 1,
                'xp_bonus' => 20,
                'sort_order' => 6,
            ],
            [
                'slug' => 'consistent-streak-3',
                'title' => '3-Day Learning Streak',
                'description' => 'Practiced for 3 consecutive days in your local timezone.',
                'icon' => 'flame',
                'badge_variant' => 'xp',
                'criteria_type' => 'streak_days',
                'criteria_target' => 3,
                'xp_bonus' => 60,
                'sort_order' => 7,
            ],
            [
                'slug' => 'xp-milestone-250',
                'title' => 'Rising Developer',
                'description' => 'Earned 250 verified XP across lessons, exercises, and assessments.',
                'icon' => 'trophy',
                'badge_variant' => 'xp',
                'criteria_type' => 'xp_total',
                'criteria_target' => 250,
                'xp_bonus' => 0,
                'sort_order' => 8,
            ],
        ];

        foreach ($achievements as $item) {
            Achievement::query()->updateOrCreate(
                ['slug' => $item['slug']],
                array_merge($item, ['is_published' => true])
            );
        }

        $missions = [
            [
                'slug' => 'complete-one-lesson',
                'title' => 'Complete one lesson',
                'description' => 'Finish any unlocked 12-step lesson on your roadmap.',
                'action_type' => 'lesson_completed',
                'target_count' => 1,
                'xp_reward' => 40,
            ],
            [
                'slug' => 'solve-two-exercises',
                'title' => 'Solve two coding exercises',
                'description' => 'Pass two interactive coding exercises with deterministic checks.',
                'action_type' => 'exercise_passed',
                'target_count' => 2,
                'xp_reward' => 50,
            ],
            [
                'slug' => 'review-previous-lesson',
                'title' => 'Review a previous lesson',
                'description' => 'Revisit a completed lesson and log a review session.',
                'action_type' => 'lesson_reviewed',
                'target_count' => 1,
                'xp_reward' => 25,
            ],
            [
                'slug' => 'pass-one-quiz',
                'title' => 'Pass one module quiz',
                'description' => 'Achieve a passing score on a module knowledge assessment.',
                'action_type' => 'quiz_passed',
                'target_count' => 1,
                'xp_reward' => 45,
            ],
        ];

        foreach ($missions as $mission) {
            DailyMission::query()->updateOrCreate(
                ['slug' => $mission['slug']],
                array_merge($mission, ['is_active' => true])
            );
        }
    }
}
