<?php

declare(strict_types=1);

namespace App\Enums;

enum LessonProgressStatus: string
{
    case Locked = 'locked';
    case Available = 'available';
    case InProgress = 'in_progress';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Locked => 'Locked',
            self::Available => 'Ready to start',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
        };
    }
}
