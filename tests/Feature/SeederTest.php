<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;

test('database seeders create canonical roles idempotently', function (): void {
    $this->seed();
    $this->seed();

    expect(Role::query()->count())->toBe(2)
        ->and(Role::query()->where('slug', UserRole::Learner->value)->exists())->toBeTrue()
        ->and(Role::query()->where('slug', UserRole::Admin->value)->exists())->toBeTrue()
        ->and(User::query()->where('email', 'admin@codequest.test')->first()?->isAdmin())->toBeTrue()
        ->and(User::query()->where('email', 'learner@codequest.test')->first()?->isLearner())->toBeTrue();
});
