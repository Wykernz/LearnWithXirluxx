<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Lesson;
use App\Models\User;
use App\Services\Learning\PrerequisiteService;

class LessonPolicy
{
    public function __construct(
        private readonly PrerequisiteService $prerequisites,
    ) {}

    public function view(User $user, Lesson $lesson): bool
    {
        return $this->prerequisites->canAccessLesson($user, $lesson);
    }

    public function complete(User $user, Lesson $lesson): bool
    {
        return $this->prerequisites->canAccessLesson($user, $lesson);
    }

    public function review(User $user, Lesson $lesson): bool
    {
        return $this->prerequisites->canAccessLesson($user, $lesson);
    }
}
