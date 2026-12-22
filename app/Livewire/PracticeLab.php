<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Contracts\CodeExecutionContract;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use App\Models\QuizQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class PracticeLab extends Component
{
    public string $mode = 'quiz';

    // --- Random Quiz Practice State ---
    public int $quizSize = 5;

    /**
     * @var list<int>
     */
    public array $quizQuestionIds = [];

    /**
     * @var array<int, list<int>>
     */
    public array $quizOptionOrders = [];

    /**
     * @var array<int|string, int|string>
     */
    public array $quizAnswers = [];

    public bool $quizSubmitted = false;

    public int $quizScore = 0;

    public int $quizTotal = 0;

    // --- Coding / Debugging / Making Code Practice State ---
    public ?int $activeExerciseId = null;

    public string $submittedAnswer = '';

    public int $revealedHintsCount = 0;

    public bool $showExplanation = false;

    public ?bool $latestPassed = null;

    public ?string $latestFeedback = null;

    /**
     * @var list<array{label: string, passed: bool, hidden: bool}>
     */
    public array $latestTestResults = [];

    public int $practiceSolvedCount = 0;

    public function mount(string $initialMode = 'quiz'): void
    {
        $this->mode = in_array($initialMode, ['quiz', 'coding', 'debugging', 'making'], true)
            ? $initialMode
            : 'quiz';

        if ($this->mode === 'quiz') {
            $this->startNewQuizDrill();
        } else {
            $this->loadRandomExercise();
        }
    }

    public function switchMode(string $mode): void
    {
        if (! in_array($mode, ['quiz', 'coding', 'debugging', 'making'], true)) {
            return;
        }

        $this->mode = $mode;
        $this->resetValidation();

        if ($mode === 'quiz') {
            $this->startNewQuizDrill();
        } else {
            $this->loadRandomExercise();
        }
    }

    public function updatedQuizSize(): void
    {
        $this->quizSize = in_array($this->quizSize, [5, 10, 20], true) ? $this->quizSize : 5;
        $this->startNewQuizDrill();
    }

    public function startNewQuizDrill(): void
    {
        $this->quizAnswers = [];
        $this->quizSubmitted = false;
        $this->quizScore = 0;
        $this->resetValidation();

        $pool = $this->quizQuestionPool();
        $selected = $pool->shuffle()->take($this->quizSize)->values();

        $this->quizQuestionIds = $selected->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $this->quizTotal = count($this->quizQuestionIds);

        $orders = [];
        foreach ($selected as $question) {
            $indices = array_keys($question->options);
            shuffle($indices);
            $orders[$question->id] = array_values(array_map('intval', $indices));
        }

        $this->quizOptionOrders = $orders;
    }

    public function submitQuizDrill(): void
    {
        $questions = $this->activeQuizQuestions();
        if ($questions->isEmpty()) {
            return;
        }

        $rules = [];
        $messages = [];

        foreach ($questions as $index => $question) {
            $maxOption = max(0, count($question->options) - 1);
            $rules["quizAnswers.{$question->id}"] = ['required', 'integer', 'min:0', "max:{$maxOption}"];
            $messages["quizAnswers.{$question->id}.required"] = 'Select an answer for Question '.($index + 1).'.';
        }

        $this->validate($rules, $messages);

        $score = 0;
        foreach ($questions as $question) {
            $chosen = (int) ($this->quizAnswers[$question->id] ?? -1);
            if ($chosen === $question->correct_option_index) {
                $score++;
            }
        }

        $this->quizScore = $score;
        $this->quizTotal = $questions->count();
        $this->quizSubmitted = true;
    }

    public function loadRandomExercise(?int $excludeId = null): void
    {
        $pool = $this->exercisePoolForMode($this->mode);

        if ($pool->isEmpty()) {
            $this->activeExerciseId = null;
            $this->resetExerciseInput(null);

            return;
        }

        $candidates = $excludeId !== null && $pool->count() > 1
            ? $pool->reject(fn (Exercise $ex): bool => $ex->id === $excludeId)->values()
            : $pool;

        /** @var Exercise $picked */
        $picked = $candidates->random();
        $this->activeExerciseId = $picked->id;
        $this->resetExerciseInput($picked);
    }

    public function nextRandomExercise(): void
    {
        $this->loadRandomExercise($this->activeExerciseId);
    }

    public function checkPracticeExercise(CodeExecutionContract $validator): void
    {
        $exercise = $this->activeExercise();
        if (! $exercise) {
            return;
        }

        $this->validate([
            'submittedAnswer' => ['required', 'string', 'max:5000'],
        ], [
            'submittedAnswer.required' => 'Enter your answer or code before checking.',
        ]);

        if (trim($this->submittedAnswer) === '') {
            $this->addError('submittedAnswer', 'Enter your answer or code before checking.');

            return;
        }

        $result = $validator->evaluate($exercise, $this->submittedAnswer);

        $this->latestPassed = $result['passed'];
        $this->latestFeedback = $result['feedback'];
        $this->latestTestResults = $result['test_results'];

        if ($result['passed']) {
            $this->showExplanation = true;
            $this->practiceSolvedCount++;
        }
    }

    public function revealNextHint(): void
    {
        $exercise = $this->activeExercise();
        $totalHints = count($exercise?->hints ?? []);

        if ($this->revealedHintsCount < $totalHints) {
            $this->revealedHintsCount++;
        }
    }

    public function revealExplanation(): void
    {
        $exercise = $this->activeExercise();
        $totalHints = count($exercise?->hints ?? []);

        if ($this->latestPassed === true || $this->revealedHintsCount >= $totalHints) {
            $this->showExplanation = true;
        }
    }

    private function resetExerciseInput(?Exercise $exercise): void
    {
        $this->submittedAnswer = ($exercise && $exercise->type->usesCodeEditor() && $exercise->starter_code)
            ? $exercise->starter_code
            : '';
        $this->revealedHintsCount = 0;
        $this->showExplanation = false;
        $this->latestPassed = null;
        $this->latestFeedback = null;
        $this->latestTestResults = [];
        $this->resetValidation();
    }

    /**
     * @return Collection<int, QuizQuestion>
     */
    private function quizQuestionPool(): Collection
    {
        $activePath = Auth::user()?->activeLearningPath();

        $query = QuizQuestion::query()
            ->whereHas('quiz', fn ($q) => $q->where('is_published', true));

        if ($activePath) {
            $pathQuestions = (clone $query)
                ->whereHas('quiz.module.roadmapStage', fn ($q) => $q->where('learning_path_id', $activePath->id))
                ->get();

            if ($pathQuestions->isNotEmpty()) {
                return $pathQuestions;
            }
        }

        return $query->get();
    }

    /**
     * @return Collection<int, QuizQuestion>
     */
    private function activeQuizQuestions(): Collection
    {
        if ($this->quizQuestionIds === []) {
            return collect();
        }

        $byId = QuizQuestion::query()
            ->whereIn('id', $this->quizQuestionIds)
            ->get()
            ->keyBy('id');

        return collect($this->quizQuestionIds)
            ->map(fn (int $id): ?QuizQuestion => $byId->get($id))
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, Exercise>
     */
    private function exercisePoolForMode(string $mode): Collection
    {
        $types = match ($mode) {
            'coding' => [ExerciseType::CompleteCode->value, ExerciseType::FillBlank->value, ExerciseType::PredictOutput->value, ExerciseType::Mcq->value],
            'debugging' => [ExerciseType::DebugCode->value, ExerciseType::FindError->value],
            'making' => [ExerciseType::WriteCode->value, ExerciseType::Challenge->value],
            default => [],
        };

        $activePath = Auth::user()?->activeLearningPath();

        $query = Exercise::query()
            ->where('is_published', true)
            ->whereIn('type', $types)
            ->with(['lesson', 'testCases']);

        if ($activePath) {
            $pathExercises = (clone $query)
                ->whereHas('lesson.module.roadmapStage', fn ($q) => $q->where('learning_path_id', $activePath->id))
                ->get();

            if ($pathExercises->isNotEmpty()) {
                return $pathExercises;
            }
        }

        return $query->get();
    }

    private function activeExercise(): ?Exercise
    {
        if ($this->activeExerciseId === null) {
            return null;
        }

        return Exercise::query()
            ->with(['lesson', 'testCases'])
            ->find($this->activeExerciseId);
    }

    public function render(): View
    {
        return view('livewire.practice-lab', [
            'quizQuestions' => $this->mode === 'quiz' ? $this->activeQuizQuestions() : collect(),
            'exercise' => $this->mode !== 'quiz' ? $this->activeExercise() : null,
            'poolCount' => $this->mode === 'quiz'
                ? $this->quizQuestionPool()->count()
                : $this->exercisePoolForMode($this->mode)->count(),
        ]);
    }
}
