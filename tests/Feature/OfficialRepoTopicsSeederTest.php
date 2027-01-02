<?php

declare(strict_types=1);

use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Module;
use Database\Seeders\OfficialRepoTopicsSeeder;

it('seeds official documentation topics across all 8 learning paths with zero empty modules and stays idempotent', function (): void {
    $this->seed();

    $lessonCountFirstRun = Lesson::query()->count();

    // Running OfficialRepoTopicsSeeder twice must not duplicate rows.
    $this->seed(OfficialRepoTopicsSeeder::class);

    expect(Lesson::query()->count())->toBe($lessonCountFirstRun)
        ->and(LearningPath::query()->count())->toBe(8);

    // Every single module across all 8 paths must now have at least 1 published lesson.
    $emptyModules = Module::query()
        ->whereDoesntHave('lessons', fn ($q) => $q->where('is_published', true))
        ->pluck('slug')
        ->all();

    expect($emptyModules)->toBe([]);

    // Confirm dedicated Express.js, C# + .NET, React & Next.js paths appear on the landing page.
    $this->get('/')
        ->assertOk()
        ->assertSee('Node.js + Express.js')
        ->assertSee('C# + .NET (ASP.NET Core)')
        ->assertSee('React &amp; React Native', false)
        ->assertSee('JavaScript + Next.js');

    // Confirm topics cite all 10 upstream official repositories.
    $expectedRepoTopics = [
        'nextjs-docs-server-client-components',
        'react-docs-describing-the-ui',
        'rn-arch-fabric-render-pipeline',
        'node-docs-esm',
        'express-docs-middleware',
        'nestjs-docs-modules',
        'laravel-docs-service-container',
        'aspnet-docs-di-lifetimes',
        'spring-boot-adoc-autoconfig',
        'sysdesign-caching-strategies',
    ];

    foreach ($expectedRepoTopics as $slug) {
        $lesson = Lesson::query()->where('slug', $slug)->withCount('contents')->first();
        expect($lesson)->not->toBeNull("Missing official topic: {$slug}")
            ->and($lesson->contents_count)->toBe(4);
    }

    // Existing SWE Fundamentals path remains untouched at exactly 155 topics.
    $sweCount = Lesson::query()
        ->whereHas('module.roadmapStage.learningPath', fn ($q) => $q->where('slug', 'essential-swe-fundamentals'))
        ->count();
    expect($sweCount)->toBe(155);
});
