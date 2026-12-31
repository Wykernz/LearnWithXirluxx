<?php

declare(strict_types=1);

namespace App\Enums;

enum MasteryBand: string
{
    case Mastered = 'mastered';
    case Good = 'good';
    case Partial = 'partial';
    case Reteach = 'reteach';

    public static function fromScore(int $score): self
    {
        return match (true) {
            $score >= 90 => self::Mastered,
            $score >= 80 => self::Good,
            $score >= 70 => self::Partial,
            default => self::Reteach,
        };
    }

    public function canAdvance(): bool
    {
        return $this === self::Mastered || $this === self::Good;
    }

    public function requiresReteach(): bool
    {
        return $this === self::Reteach;
    }

    public function label(): string
    {
        return match ($this) {
            self::Mastered => 'Mastered (90–100%)',
            self::Good => 'Good Understanding (80–89%)',
            self::Partial => 'Partial Understanding (70–79%)',
            self::Reteach => 'Needs Re-Teaching (<70%)',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Mastered => 'success',
            self::Good => 'accent',
            self::Partial => 'warning',
            self::Reteach => 'danger',
        };
    }

    public function guidance(): string
    {
        return match ($this) {
            self::Mastered => 'Excellent understanding! You have mastered this topic and are ready to advance.',
            self::Good => 'Good understanding! Review minor edge cases briefly and advance.',
            self::Partial => 'Partial understanding. Complete additional practice on weak points before moving ahead.',
            self::Reteach => 'Score is below 70%. Re-study the flagged weak concepts before advancing to the next topic.',
        };
    }
}
