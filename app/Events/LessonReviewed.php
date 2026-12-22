<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LessonReviewed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly Lesson $lesson,
        public readonly int $reviewCount,
    ) {}
}
