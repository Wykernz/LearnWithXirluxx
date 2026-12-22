<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Contracts\CodeExecutionContract;
use App\Events\ExercisePassed;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ExerciseAttemptService
{
    public function __construct(
        private readonly CodeExecutionContract $validator,
    ) {}

    public function submit(User $user, Exercise $exercise, string $submittedAnswer, int $hintsUsed = 0): ExerciseAttempt
    {
        $evaluation = $this->validator->evaluate($exercise, $submittedAnswer);

        return DB::transaction(function () use ($user, $exercise, $submittedAnswer, $hintsUsed, $evaluation): ExerciseAttempt {
            $nextAttemptNumber = (int) ExerciseAttempt::query()
                ->where('user_id', $user->id)
                ->where('exercise_id', $exercise->id)
                ->max('attempt_number') + 1;

            $attempt = ExerciseAttempt::query()->create([
                'user_id' => $user->id,
                'exercise_id' => $exercise->id,
                'submitted_answer' => $submittedAnswer,
                'is_correct' => $evaluation['passed'],
                'hints_used' => max(0, $hintsUsed),
                'attempt_number' => $nextAttemptNumber,
                'feedback' => $evaluation['feedback'],
                'test_results' => $evaluation['test_results'],
                'submitted_at' => now(),
            ]);

            if ($attempt->is_correct) {
                DB::afterCommit(static fn () => ExercisePassed::dispatch($user, $exercise));
            }

            return $attempt;
        });
    }

    public function hasUserPassed(User $user, Exercise $exercise): bool
    {
        return ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->where('exercise_id', $exercise->id)
            ->where('is_correct', true)
            ->exists();
    }
}
