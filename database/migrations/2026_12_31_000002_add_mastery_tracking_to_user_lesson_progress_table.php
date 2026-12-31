<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_lesson_progress', function (Blueprint $table): void {
            $table->unsignedTinyInteger('mastery_score')->nullable()->after('last_reviewed_at');
            $table->string('mastery_band', 24)->nullable()->after('mastery_score');
            $table->json('weak_concepts')->nullable()->after('mastery_band');
        });
    }

    public function down(): void
    {
        Schema::table('user_lesson_progress', function (Blueprint $table): void {
            $table->dropColumn([
                'mastery_score',
                'mastery_band',
                'weak_concepts',
            ]);
        });
    }
};
