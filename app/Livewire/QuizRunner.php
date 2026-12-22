<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Services\Assessment\QuizGradingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class QuizRunner extends Component
{
    public Quiz $quiz;

    /**
     * @var array<int|string, int|string>
     */
    public array $answers = [];

    /**
     * Shuffled list of question IDs for the current attempt.
     *
     * @var list<int>
     */
    public array $questionOrder = [];

    /**
     * Shuffled display order of original option indices per question ID.
     *
     * @var array<int, list<int>>
     */
    public array $optionOrders = [];

    public ?QuizAttempt $latestAttempt = null;

    public int $bestPercentage = 0;

    public int $attemptCount = 0;

    public bool $submitted = false;

    public function mount(Quiz $quiz): void
    {
        $this->quiz = $quiz->loadMissing('questions');
        $this->shuffleQuestions();
        $this->loadHistory();
    }

    public function shuffleQuestions(): void
    {
        $questions = $this->quiz->questions;
        $ids = $questions->pluck('id')->map(fn ($id): int => (int) $id)->all();
        shuffle($ids);
        $this->questionOrder = $ids;

        $optionOrders = [];
        foreach ($questions as $question) {
            $indices = array_keys($question->options);
            shuffle($indices);
            $optionOrders[$question->id] = array_values(array_map('intval', $indices));
        }

        $this->optionOrders = $optionOrders;
    }

    public function submit(QuizGradingService $gradingService): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $rules = [];
        $messages = [];

        foreach ($this->orderedQuestions() as $index => $question) {
            $maxOption = max(0, count($question->options) - 1);
            $rules["answers.{$question->id}"] = ['required', 'integer', 'min:0', "max:{$maxOption}"];
            $messages["answers.{$question->id}.required"] = 'Please select an answer for Question '.($index + 1).'.';
        }

        $this->validate($rules, $messages);

        $this->latestAttempt = $gradingService->gradeAndRecord($user, $this->quiz, $this->answers);
        $this->submitted = true;
        $this->loadHistory();
    }

    public function retake(): void
    {
        $this->answers = [];
        $this->submitted = false;
        $this->resetValidation();
        $this->shuffleQuestions();
    }

    /**
     * @return Collection<int, QuizQuestion>
     */
    private function orderedQuestions(): Collection
    {
        $byId = $this->quiz->questions->keyBy('id');

        return collect($this->questionOrder)
            ->map(fn (int $id): ?QuizQuestion => $byId->get($id))
            ->filter()
            ->values();
    }

    private function loadHistory(): void
    {
        $userId = Auth::id();
        if (! $userId) {
            return;
        }

        $attempts = QuizAttempt::query()
            ->where('user_id', $userId)
            ->where('quiz_id', $this->quiz->id)
            ->orderByDesc('completed_at')
            ->get();

        $this->attemptCount = $attempts->count();
        $this->bestPercentage = (int) ($attempts->max('percentage') ?? 0);

        if ($this->latestAttempt === null && $attempts->isNotEmpty()) {
            $this->latestAttempt = $attempts->first();
        }
    }

    public function render(): View
    {
        return view('livewire.quiz-runner', [
            'orderedQuestions' => $this->orderedQuestions(),
        ]);
    }
}
