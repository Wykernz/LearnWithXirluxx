<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', function (Blueprint $table): void {
            $table->boolean('parallel_enabled')->default(false)->after('requests_per_minute');
            $table->unsignedTinyInteger('max_parallel_models')->default(2)->after('parallel_enabled');
            $table->unsignedTinyInteger('parallel_timeout_seconds')->default(20)->after('max_parallel_models');
            $table->boolean('allow_paid_fallback')->default(false)->after('parallel_timeout_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'parallel_enabled',
                'max_parallel_models',
                'parallel_timeout_seconds',
                'allow_paid_fallback',
            ]);
        });
    }
};
