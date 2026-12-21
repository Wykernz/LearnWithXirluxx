<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')
                ->nullable()
                ->after('id')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->string('timezone', 64)->default('UTC')->after('password');
            $table->string('theme_preference', 16)->default('system')->after('timezone');
            $table->unsignedInteger('total_xp')->default(0)->after('theme_preference');
            $table->unsignedSmallInteger('current_level')->default(1)->after('total_xp');
            $table->boolean('leaderboard_opt_in')->default(false)->after('current_level');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ADD CONSTRAINT users_total_xp_non_negative CHECK (total_xp >= 0)');
            DB::statement('ALTER TABLE users ADD CONSTRAINT users_current_level_positive CHECK (current_level >= 1)');
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_theme_preference_valid CHECK (theme_preference IN ('system', 'light', 'dark'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_total_xp_non_negative');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_current_level_positive');
            DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_theme_preference_valid');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn([
                'timezone',
                'theme_preference',
                'total_xp',
                'current_level',
                'leaderboard_opt_in',
            ]);
        });

        Schema::dropIfExists('roles');
    }
};
