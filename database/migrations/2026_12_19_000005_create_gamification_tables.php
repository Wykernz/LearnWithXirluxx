<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_xp', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('idempotency_key', 140)->unique();
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('points');
            $table->string('description', 220);
            $table->timestamp('awarded_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'awarded_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('user_streaks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->date('last_activity_date')->nullable();
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 140);
            $table->string('description', 255);
            $table->string('icon', 40)->default('award');
            $table->string('badge_variant', 20)->default('accent');
            $table->string('criteria_type', 40);
            $table->unsignedInteger('criteria_target')->default(1);
            $table->unsignedSmallInteger('xp_bonus')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('user_achievements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('achievement_id')
                ->constrained('achievements')
                ->cascadeOnDelete();
            $table->timestamp('unlocked_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'achievement_id']);
            $table->index(['user_id', 'unlocked_at']);
        });

        Schema::create('daily_missions', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 160);
            $table->string('description', 255);
            $table->string('action_type', 40);
            $table->unsignedTinyInteger('target_count')->default(1);
            $table->unsignedSmallInteger('xp_reward')->default(40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('user_missions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('daily_mission_id')
                ->constrained('daily_missions')
                ->cascadeOnDelete();
            $table->date('mission_date');
            $table->unsignedTinyInteger('progress_count')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'daily_mission_id', 'mission_date']);
            $table->index(['user_id', 'mission_date']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_xp ADD CONSTRAINT user_xp_points_positive CHECK (points > 0)');
            DB::statement('ALTER TABLE achievements ADD CONSTRAINT achievements_target_positive CHECK (criteria_target > 0)');
            DB::statement('ALTER TABLE daily_missions ADD CONSTRAINT daily_missions_target_positive CHECK (target_count > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_missions');
        Schema::dropIfExists('daily_missions');
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('user_streaks');
        Schema::dropIfExists('user_xp');
    }
};
