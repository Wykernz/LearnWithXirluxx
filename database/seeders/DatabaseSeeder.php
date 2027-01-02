<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            LearningPathSeeder::class,
            PhpLaravelCurriculumSeeder::class,
            PhpLaravelAdvancedCurriculumSeeder::class,
            StarterPathsCurriculumSeeder::class,
            NextJsFoundationsCurriculumSeeder::class,
            NextJsFullStackCurriculumSeeder::class,
            ExerciseAndQuizSeeder::class,
            AdvancedPracticeSeeder::class,
            NextJsPracticeSeeder::class,
            GamificationSeeder::class,
            ProjectAndJobReadinessSeeder::class,
            NextJsProjectsSeeder::class,
            SweFundamentalsRoadmapSeeder::class,
            OfficialRepoTopicsSeeder::class,
            AiModelRegistrySeeder::class,
        ]);

        // Demo accounts are strictly limited to non-production environments.
        if (! app()->isProduction()) {
            $learnerRole = Role::query()->where('slug', UserRole::Learner->value)->firstOrFail();
            $adminRole = Role::query()->where('slug', UserRole::Admin->value)->firstOrFail();

            $learner = User::query()->firstOrNew(['email' => 'learner@codequest.test']);
            if (! $learner->exists) {
                $learner->forceFill([
                    'role_id' => $learnerRole->id,
                    'name' => 'Alex Learner',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'timezone' => 'UTC',
                    'theme_preference' => 'system',
                    'total_xp' => 0,
                    'current_level' => 1,
                    'leaderboard_opt_in' => false,
                ])->save();
            }

            $admin = User::query()->firstOrNew(['email' => 'admin@codequest.test']);
            if (! $admin->exists) {
                $admin->forceFill([
                    'role_id' => $adminRole->id,
                    'name' => 'Xirluxxkodo Admin',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'timezone' => 'UTC',
                    'theme_preference' => 'system',
                    'total_xp' => 0,
                    'current_level' => 1,
                    'leaderboard_opt_in' => false,
                ])->save();
            }
        }
    }
}
