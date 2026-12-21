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
        Schema::create('learning_paths', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('language', 60);
            $table->string('framework', 80);
            $table->string('tagline', 200);
            $table->text('description');
            $table->string('icon', 40)->default('code-2');
            $table->unsignedSmallInteger('estimated_weeks')->default(16);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('roadmap_stages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_path_id')
                ->constrained('learning_paths')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('stage_number');
            $table->string('slug', 100);
            $table->string('title', 140);
            $table->text('description');
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['learning_path_id', 'stage_number']);
            $table->unique(['learning_path_id', 'slug']);
            $table->index(['learning_path_id', 'sort_order']);
        });

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('roadmap_stage_id')
                ->constrained('roadmap_stages')
                ->cascadeOnDelete();
            $table->string('slug', 120);
            $table->string('title', 160);
            $table->text('description');
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->unique(['roadmap_stage_id', 'slug']);
            $table->index(['roadmap_stage_id', 'is_published', 'sort_order']);
        });

        Schema::create('lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('module_id')
                ->constrained('modules')
                ->cascadeOnDelete();
            $table->string('slug', 140)->unique();
            $table->string('title', 180);
            $table->string('summary', 300);
            $table->json('learning_objectives');
            $table->unsignedSmallInteger('estimated_minutes')->default(15);
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['module_id', 'is_published', 'sort_order']);
        });

        Schema::create('lesson_contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('step_number');
            $table->string('step_type', 40);
            $table->string('heading', 180);
            $table->text('content_markdown');
            $table->text('code_snippet')->nullable();
            $table->string('code_language', 40)->nullable();
            $table->json('line_explanations')->nullable();
            $table->text('expected_output')->nullable();
            $table->timestamps();

            $table->unique(['lesson_id', 'step_number']);
        });

        Schema::create('lesson_prerequisites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lesson_id')
                ->constrained('lessons')
                ->cascadeOnDelete();
            $table->foreignId('prerequisite_lesson_id')
                ->constrained('lessons')
                ->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['lesson_id', 'prerequisite_lesson_id']);
            $table->index('prerequisite_lesson_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE roadmap_stages ADD CONSTRAINT roadmap_stages_number_range CHECK (stage_number BETWEEN 1 AND 8)');
            DB::statement('ALTER TABLE lessons ADD CONSTRAINT lessons_estimated_minutes_positive CHECK (estimated_minutes > 0)');
            DB::statement('ALTER TABLE lesson_contents ADD CONSTRAINT lesson_contents_step_range CHECK (step_number BETWEEN 1 AND 12)');
            DB::statement('ALTER TABLE lesson_prerequisites ADD CONSTRAINT lesson_prerequisites_no_self_loop CHECK (lesson_id <> prerequisite_lesson_id)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_prerequisites');
        Schema::dropIfExists('lesson_contents');
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('roadmap_stages');
        Schema::dropIfExists('learning_paths');
    }
};
