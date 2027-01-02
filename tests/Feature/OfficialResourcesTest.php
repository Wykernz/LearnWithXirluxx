<?php

declare(strict_types=1);

use App\Models\User;

it('defines all 10 official documentation and system design resources', function (): void {
    $resources = config('official_resources');

    expect($resources)->toBeArray()->toHaveCount(10);

    $urls = array_column($resources, 'url');
    expect($urls)->toContain(
        'https://github.com/vercel/next.js/blob/canary/docs/index.mdx',
        'https://github.com/reactjs/react.dev',
        'https://github.com/react/react-native-website',
        'https://github.com/nodejs/node/blob/main/doc/README.md',
        'https://github.com/expressjs/expressjs.com',
        'https://github.com/nestjs/docs.nestjs.com',
        'https://github.com/laravel/docs',
        'https://github.com/dotnet/aspnetcore.docs',
        'https://github.com/spring-projects/spring-boot',
        'https://github.com/donnemartin/system-design-primer',
    );
});

it('renders the official resources page for guests and signed-in learners with filtering', function (): void {
    $this->get(route('resources.index'))
        ->assertOk()
        ->assertSee('Official Docs')
        ->assertSee('vercel/next.js')
        ->assertSee('laravel.com/llms.txt')
        ->assertSee('dotnet/AspNetCore.Docs')
        ->assertSee('spring-projects/spring-boot')
        ->assertSee('donnemartin/system-design-primer');

    $learner = User::factory()->create();

    $this->actingAs($learner)
        ->get(route('resources.index', ['category' => 'System Design']))
        ->assertOk()
        ->assertSee('donnemartin/system-design-primer')
        ->assertDontSee('reactjs/react.dev');

    $this->actingAs($learner)
        ->get(route('resources.index', ['q' => 'adoc']))
        ->assertOk()
        ->assertSee('spring-projects/spring-boot')
        ->assertDontSee('expressjs/expressjs.com');
});

it('exposes official resources via the versioned api with path filtering', function (): void {
    $this->getJson('/api/v1/resources')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 10);

    $this->getJson('/api/v1/resources?path=php-laravel')
        ->assertOk()
        ->assertJsonFragment(['slug' => 'laravel'])
        ->assertJsonFragment(['slug' => 'system-design-primer'])
        ->assertJsonMissing(['slug' => 'react-native']);
});
