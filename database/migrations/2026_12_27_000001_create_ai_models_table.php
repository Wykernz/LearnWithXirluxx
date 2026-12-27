<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_models', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 32);
            $table->string('model_id', 160);
            $table->string('display_name', 160);
            $table->boolean('is_enabled')->default(true);
            $table->boolean('is_paid')->default(false);
            $table->unsignedInteger('context_window')->nullable();
            $table->decimal('input_cost_per_million', 10, 4)->default(0);
            $table->decimal('output_cost_per_million', 10, 4)->default(0);
            $table->json('capabilities')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['provider', 'model_id']);
            $table->index(['provider', 'is_enabled', 'is_paid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_models');
    }
};
