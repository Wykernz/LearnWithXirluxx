<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Platform Identity
    |--------------------------------------------------------------------------
    */
    'name' => env('APP_NAME', 'Xirluxxkodo'),
    'tagline' => 'Learn by understanding, practice by doing, and become job-ready by building real projects.',

    /*
    |--------------------------------------------------------------------------
    | Gamification Defaults (Expanded in Phase 5)
    |--------------------------------------------------------------------------
    */
    'xp' => [
        'lesson_completed' => 50,
        'exercise_passed' => 25,
        'quiz_passed' => 60,
        'project_milestone' => 120,
        'daily_mission' => 40,
    ],

    /*
    |--------------------------------------------------------------------------
    | Supported Learning Paths (DB-seeded in Phase 3)
    |--------------------------------------------------------------------------
    */
    'initial_paths' => [
        ['name' => 'PHP + Laravel', 'slug' => 'php-laravel'],
        ['name' => 'Java + Spring Boot', 'slug' => 'java-spring-boot'],
        ['name' => 'JavaScript + Next.js', 'slug' => 'javascript-nextjs'],
        ['name' => 'JavaScript + NestJS', 'slug' => 'javascript-nestjs'],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Preference Options
    |--------------------------------------------------------------------------
    */
    'themes' => ['system', 'light', 'dark'],

    'common_timezones' => [
        'UTC',
        'Asia/Manila',
        'Asia/Singapore',
        'Asia/Tokyo',
        'Asia/Kolkata',
        'Europe/London',
        'Europe/Berlin',
        'America/New_York',
        'America/Chicago',
        'America/Denver',
        'America/Los_Angeles',
        'Australia/Sydney',
    ],
];
