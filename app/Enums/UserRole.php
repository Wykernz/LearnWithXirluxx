<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Learner = 'learner';
    case Admin = 'admin';

    /**
     * Human-readable label shown in the UI.
     */
    public function label(): string
    {
        return match ($this) {
            self::Learner => 'Learner',
            self::Admin => 'Administrator',
        };
    }

    /**
     * Default role description stored in the roles table.
     */
    public function description(): string
    {
        return match ($this) {
            self::Learner => 'Standard learner account with access to assigned roadmaps, exercises, projects, and AI Tutor.',
            self::Admin => 'Authorized administrator with access to curriculum management, user analytics, and AI usage settings.',
        };
    }
}
