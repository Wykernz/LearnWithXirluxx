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
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_path_id')
                ->constrained('learning_paths')
                ->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('title', 180);
            $table->string('difficulty', 20)->default('beginner');
            $table->string('summary', 300);
            $table->text('description_md');
            $table->json('learning_objectives');
            $table->text('features_md');
            $table->text('suggested_schema_md');
            $table->text('acceptance_criteria_md');
            $table->text('testing_requirements_md');
            $table->text('deployment_guide_md');
            $table->text('portfolio_template_md');
            $table->unsignedSmallInteger('estimated_hours')->default(8);
            $table->unsignedSmallInteger('xp_reward')->default(150);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['learning_path_id', 'is_published', 'sort_order']);
        });

        Schema::create('project_milestones', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->text('acceptance_criteria');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['project_id', 'sort_order']);
        });

        Schema::create('user_milestone_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('project_milestone_id')
                ->constrained('project_milestones')
                ->cascadeOnDelete();
            $table->timestamp('completed_at')->useCurrent();
            $table->timestamps();

            $table->unique(['user_id', 'project_milestone_id']);
        });

        Schema::create('project_submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->string('repository_url', 255);
            $table->string('live_url', 255)->nullable();
            $table->text('summary_md');
            $table->boolean('readme_verified')->default(false);
            $table->boolean('tests_included')->default(false);
            $table->string('status', 24)->default('submitted');
            $table->text('reviewer_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'project_id']);
            $table->index(['status', 'submitted_at']);
        });

        Schema::create('job_readiness_domains', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('description', 255);
            $table->unsignedTinyInteger('weight')->default(10);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
        });

        Schema::create('interview_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_readiness_domain_id')
                ->constrained('job_readiness_domains')
                ->cascadeOnDelete();
            $table->foreignId('learning_path_id')
                ->nullable()
                ->constrained('learning_paths')
                ->nullOnDelete();
            $table->string('category', 30);
            $table->string('difficulty', 20)->default('beginner');
            $table->text('question');
            $table->text('ideal_answer_guide');
            $table->text('follow_up_tip')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['category', 'is_published', 'sort_order']);
        });

        Schema::create('job_readiness_assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('learning_path_id')
                ->nullable()
                ->constrained('learning_paths')
                ->nullOnDelete();
            $table->json('domain_scores');
            $table->unsignedTinyInteger('overall_score');
            $table->boolean('is_job_ready')->default(false);
            $table->json('skill_gaps');
            $table->json('github_checklist')->nullable();
            $table->timestamp('assessed_at')->useCurrent();
            $table->timestamps();

            $table->index(['user_id', 'assessed_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE job_readiness_assessments ADD CONSTRAINT jra_overall_score_range CHECK (overall_score BETWEEN 0 AND 100)');
            DB::statement("ALTER TABLE project_submissions ADD CONSTRAINT project_submissions_status_valid CHECK (status IN ('draft', 'submitted', 'needs_revision', 'approved'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_readiness_assessments');
        Schema::dropIfExists('interview_questions');
        Schema::dropIfExists('job_readiness_domains');
        Schema::dropIfExists('project_submissions');
        Schema::dropIfExists('user_milestone_progress');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('projects');
    }
};
