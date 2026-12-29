<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_routing_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 48)->unique();
            $table->foreignId('primary_ai_model_id')
                ->nullable()
                ->constrained('ai_models')
                ->nullOnDelete();
            $table->json('fallback_model_ids')->nullable();
            $table->boolean('allow_paid_fallback')->default(false);
            $table->unsignedTinyInteger('max_retries')->default(1);
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_routing_rules');
    }
};
