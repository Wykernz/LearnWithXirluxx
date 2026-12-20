<?php

declare(strict_types=1);

namespace App\Enums;

enum ExecutionMode: string
{
    case Deterministic = 'deterministic';
    case SandboxPending = 'sandbox_pending';

    public function label(): string
    {
        return match ($this) {
            self::Deterministic => 'Instant Deterministic Check',
            self::SandboxPending => 'Guided Deterministic Check (Live Sandbox Not Yet Enabled)',
        };
    }
}
