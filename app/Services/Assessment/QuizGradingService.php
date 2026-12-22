<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Events\QuizPassed;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class QuizGradingService
{
    /**
     * Grade a learner's quiz submission and persist the attempt atomically.
     *
     * @param  array<int|string, int|string>  $submittedAnswers  Map of question_id => chosen_option_index
     */
    public function gradeAndRecord(User $user, Quiz $quiz, array $submittedAnswers): QuizAttempt
    {
        $questions = $quiz->relationLoaded('questions')
            ? $quiz->questions
            : $quiz->questions()->orderBy('sort_order')->get();

        $total = $questions->count();
        $score = 0;
        $normalizedAnswers = [];

        foreach ($questions as $question) {
            $rawChoice = $submittedAnswers[$question->id] ?? $submittedAnswers[(string) $question->id] ?? null;
            $choice = $rawChoice !== null ? (int) $rawChoice : null;
            $normalizedAnswers[(string) $question->id] = $choice;

            if ($choice !== null && $choice === $question->correct_option_index) {
                $score++;
            }
        }

        $percentage = $total > 0 ? (int) round(($score / $total) * 100) : 0;
        $passed = $total > 0 && $percentage >= $quiz->passing_score_percentage;

        return DB::transaction(function () use ($user, $quiz, $normalizedAnswers, $score, $total, $percentage, $passed): QuizAttempt {
            $attempt = QuizAttempt::query()->create([
                'user_id' => $user->id,
                'quiz_id' => $quiz->id,
                'answers' => $normalizedAnswers,
                'score' => $score,
                'total_questions' => $total,
                'percentage' => $percentage,
                'passed' => $passed,
                'completed_at' => now(),
            ]);

            if ($attempt->passed) {
                DB::afterCommit(static fn () => QuizPassed::dispatch($user, $quiz));
            }

            return $attempt;
        });
    }
}
