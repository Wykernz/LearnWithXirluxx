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
        Schema::create('user_learning_paths', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('learning_path_id')
                ->constrained('learning_paths')
                ->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'learning_path_id']);
            $table->index(['user_id', 'is_active']);
        });

        Schema::create('user_module_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('module_id')
                ->constrained('modules')
                ->restrictOnDelete();
            $table->unsignedSmallInteger('completed_lessons_count')->default(0);
            $table->unsignedSmallInteger('total_required_lessons_count')->default(0);
            $table->unsignedTinyInteger('completion_percentage')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'module_id']);
        });

        Schema::create('user_lesson_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->restrictOnDelete();
            $table->string('status', 20)->default('in_progress');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('review_count')->default(0);
            $table->timestamp('last_reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'lesson_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('user_lesson_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->cascadeOnDelete();
            $table->text('content')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'lesson_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE user_module_progress ADD CONSTRAINT user_module_progress_pct_range CHECK (completion_percentage BETWEEN 0 AND 100)');
            DB::statement("ALTER TABLE user_lesson_progress ADD CONSTRAINT user_lesson_progress_status_valid CHECK (status IN ('locked', 'available', 'in_progress', 'completed'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_lesson_notes');
        Schema::dropIfExists('user_lesson_progress');
        Schema::dropIfExists('user_module_progress');
        Schema::dropIfExists('user_learning_paths');
    }
};
