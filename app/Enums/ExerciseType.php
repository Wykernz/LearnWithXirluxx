<?php

declare(strict_types=1);

namespace App\Enums;

enum ExerciseType: string
{
    case Mcq = 'mcq';
    case FillBlank = 'fill_blank';
    case PredictOutput = 'predict_output';
    case FindError = 'find_error';
    case CompleteCode = 'complete_code';
    case WriteCode = 'write_code';
    case DebugCode = 'debug_code';
    case Challenge = 'challenge';

    public function label(): string
    {
        return match ($this) {
            self::Mcq => 'Multiple Choice',
            self::FillBlank => 'Fill in the Blank',
            self::PredictOutput => 'Predict the Output',
            self::FindError => 'Find the Error',
            self::CompleteCode => 'Complete the Code',
            self::WriteCode => 'Write Code',
            self::DebugCode => 'Debug Program',
            self::Challenge => 'Coding Challenge',
        };
    }

    public function usesCodeEditor(): bool
    {
        return in_array($this, [
            self::CompleteCode,
            self::WriteCode,
            self::DebugCode,
            self::Challenge,
        ], true);
    }
}
