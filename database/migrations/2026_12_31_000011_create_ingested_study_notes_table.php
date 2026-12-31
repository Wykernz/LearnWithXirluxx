<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingested_study_notes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained('lessons')->nullOnDelete();
            $table->string('idempotency_key', 120)->unique();
            $table->string('title', 180);
            $table->string('source_type', 32)->default('markdown');
            $table->text('content_text');
            $table->text('summary_md')->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->string('status', 24)->default('processed');
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingested_study_notes');
    }
};
