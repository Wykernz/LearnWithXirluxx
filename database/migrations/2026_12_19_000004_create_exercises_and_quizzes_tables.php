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
        Schema::create('exercises', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('title', 180);
            $table->string('type', 30);
            $table->string('execution_mode', 30)->default('deterministic');
            $table->string('difficulty', 20)->default('beginner');
            $table->string('learning_objective', 255);
            $table->text('problem_description');
            $table->text('starter_code')->nullable();
            $table->string('code_language', 40)->nullable();
            $table->text('expected_behavior');
            $table->text('example_input')->nullable();
            $table->text('example_output')->nullable();
            $table->json('options')->nullable();
            $table->json('hints');
            $table->text('explanation');
            $table->unsignedSmallInteger('xp_reward')->default(25);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['lesson_id', 'is_published', 'sort_order']);
            $table->index(['difficulty', 'is_published']);
        });

        Schema::create('exercise_test_cases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('exercise_id')
                ->constrained('exercises')
                ->cascadeOnDelete();
            $table->string('label', 120);
            $table->text('input_data')->nullable();
            $table->text('expected_output');
            $table->string('match_strategy', 30)->default('normalized');
            $table->boolean('is_hidden')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['exercise_id', 'sort_order']);
        });

        Schema::create('exercise_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('exercise_id')
                ->constrained('exercises')
                ->cascadeOnDelete();
            $table->text('submitted_answer');
            $table->boolean('is_correct')->default(false);
            $table->unsignedTinyInteger('hints_used')->default(0);
            $table->unsignedInteger('attempt_number')->default(1);
            $table->text('feedback');
            $table->json('test_results')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'exercise_id', 'created_at']);
            $table->index(['user_id', 'is_correct']);
        });

        Schema::create('quizzes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('module_id')
                ->constrained('modules')
                ->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('title', 180);
            $table->text('description');
            $table->unsignedTinyInteger('passing_score_percentage')->default(70);
            $table->unsignedSmallInteger('xp_reward')->default(60);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['module_id', 'is_published']);
        });

        Schema::create('quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('quiz_id')
                ->constrained('quizzes')
                ->cascadeOnDelete();
            $table->text('question_text');
            $table->text('code_snippet')->nullable();
            $table->string('code_language', 40)->nullable();
            $table->json('options');
            $table->unsignedTinyInteger('correct_option_index');
            $table->text('explanation');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['quiz_id', 'sort_order']);
        });

        Schema::create('quiz_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('quiz_id')
                ->constrained('quizzes')
                ->cascadeOnDelete();
            $table->json('answers');
            $table->unsignedSmallInteger('score');
            $table->unsignedSmallInteger('total_questions');
            $table->unsignedTinyInteger('percentage');
            $table->boolean('passed')->default(false);
            $table->timestamp('completed_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'quiz_id', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE quizzes ADD CONSTRAINT quizzes_passing_pct_range CHECK (passing_score_percentage BETWEEN 1 AND 100)');
            DB::statement('ALTER TABLE quiz_attempts ADD CONSTRAINT quiz_attempts_pct_range CHECK (percentage BETWEEN 0 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('exercise_attempts');
        Schema::dropIfExists('exercise_test_cases');
        Schema::dropIfExists('exercises');
    }
};
