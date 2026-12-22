<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Services\Assessment\ExerciseAttemptService;
use App\Services\Learning\PrerequisiteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class ExerciseRunner extends Component
{
    public Exercise $exercise;

    public string $submittedAnswer = '';

    public int $revealedHintsCount = 0;

    public bool $showExplanation = false;

    public bool $hasPassed = false;

    public int $attemptCount = 0;

    public ?string $latestFeedback = null;

    public ?bool $latestPassed = null;

    /**
     * @var list<array{label: string, passed: bool, hidden: bool}>
     */
    public array $latestTestResults = [];

    public function mount(Exercise $exercise): void
    {
        $this->exercise = $exercise->loadMissing(['lesson', 'testCases']);

        if ($this->exercise->type->usesCodeEditor() && $this->exercise->starter_code) {
            $this->submittedAnswer = $this->exercise->starter_code;
        }

        $userId = Auth::id();
        if ($userId) {
            $attempts = ExerciseAttempt::query()
                ->where('user_id', $userId)
                ->where('exercise_id', $this->exercise->id)
                ->orderByDesc('attempt_number')
                ->get();

            $this->attemptCount = $attempts->count();
            $this->hasPassed = $attempts->contains(fn (ExerciseAttempt $a): bool => $a->is_correct);

            $latest = $attempts->first();
            if ($latest) {
                $this->latestFeedback = $latest->feedback;
                $this->latestPassed = $latest->is_correct;
                $this->latestTestResults = $latest->test_results ?? [];
                if ($this->hasPassed) {
                    $this->showExplanation = true;
                }
            }
        }
    }

    public function submit(
        ExerciseAttemptService $attemptService,
        PrerequisiteService $prerequisites,
    ): void {
        $user = Auth::user();

        if (! $user || ! $prerequisites->canAccessLesson($user, $this->exercise->lesson)) {
            abort(403, 'Complete prerequisite lessons before attempting this exercise.');
        }

        $this->validate([
            'submittedAnswer' => ['required', 'string', 'max:5000'],
        ], [
            'submittedAnswer.required' => 'Please enter or choose an answer before submitting.',
        ]);

        if (trim($this->submittedAnswer) === '') {
            $this->addError('submittedAnswer', 'Please enter or choose an answer before submitting.');

            return;
        }

        $attempt = $attemptService->submit(
            $user,
            $this->exercise,
            $this->submittedAnswer,
            $this->revealedHintsCount
        );

        $this->attemptCount = $attempt->attempt_number;
        $this->latestFeedback = $attempt->feedback;
        $this->latestPassed = $attempt->is_correct;
        $this->latestTestResults = $attempt->test_results ?? [];

        if ($attempt->is_correct) {
            $this->hasPassed = true;
            $this->showExplanation = true;
        }
    }

    public function revealNextHint(): void
    {
        $totalHints = count($this->exercise->hints ?? []);

        if ($this->revealedHintsCount < $totalHints) {
            $this->revealedHintsCount++;
        }
    }

    public function revealExplanation(): void
    {
        $totalHints = count($this->exercise->hints ?? []);

        if ($this->hasPassed || ($this->attemptCount > 0 && $this->revealedHintsCount >= $totalHints)) {
            $this->showExplanation = true;
        }
    }

    public function render(): View
    {
        return view('livewire.exercise-runner');
    }
}
