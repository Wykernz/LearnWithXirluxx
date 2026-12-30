<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_usage_logs', function (Blueprint $table): void {
            $table->string('provider', 32)->nullable()->after('ai_conversation_id');
            $table->string('request_category', 48)->nullable()->after('model');
            $table->decimal('estimated_cost_usd', 12, 6)->default(0)->after('completion_tokens');
            $table->unsignedInteger('quota_remaining')->nullable()->after('estimated_cost_usd');
            $table->boolean('was_cached')->default(false)->after('latency_ms');
            $table->boolean('was_fallback')->default(false)->after('was_cached');
            $table->boolean('is_parallel')->default(false)->after('was_fallback');

            $table->index(['provider', 'created_at']);
            $table->index(['request_category', 'created_at']);
            $table->index(['was_cached', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ai_usage_logs', function (Blueprint $table): void {
            $table->dropIndex(['provider', 'created_at']);
            $table->dropIndex(['request_category', 'created_at']);
            $table->dropIndex(['was_cached', 'created_at']);

            $table->dropColumn([
                'provider',
                'request_category',
                'estimated_cost_usd',
                'quota_remaining',
                'was_cached',
                'was_fallback',
                'is_parallel',
            ]);
        });
    }
};
