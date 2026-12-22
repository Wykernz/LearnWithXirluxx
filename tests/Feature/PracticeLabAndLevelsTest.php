<?php

declare(strict_types=1);

use App\Livewire\PracticeLab;
use App\Livewire\QuizRunner;
use App\Models\Exercise;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Models\UserLearningPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

function createLearnerOnPhpLaravel(): User
{
    $user = User::factory()->create();
    $path = LearningPath::query()->where('slug', 'php-laravel')->firstOrFail();

    UserLearningPath::query()->create([
        'user_id' => $user->id,
        'learning_path_id' => $path->id,
        'is_active' => true,
        'started_at' => now(),
    ]);

    return $user;
}

test('php laravel roadmap has published 12-step lessons across all 8 levels', function () {
    $path = LearningPath::query()
        ->where('slug', 'php-laravel')
        ->with(['stages.modules.lessons.contents'])
        ->firstOrFail();

    expect($path->stages)->toHaveCount(8);

    foreach ($path->stages as $stage) {
        $publishedLessons = $stage->modules
            ->flatMap(fn ($module) => $module->lessons)
            ->filter(fn (Lesson $lesson): bool => $lesson->is_published);

        expect($publishedLessons->count())
            ->toBeGreaterThanOrEqual(1, "Stage {$stage->level_number} ({$stage->title}) should have at least one published lesson.");
    }

    $advancedSlugs = [
        'php-oop-classes-objects',
        'php-composer-sql-basics',
        'laravel-mvc-routing',
        'laravel-eloquent-orm',
        'laravel-auth-rest-apis',
        'laravel-automated-testing-pest',
        'laravel-project-architecture',
        'laravel-queues-caching-deploy',
        'laravel-portfolio-interviews',
    ];

    foreach ($advancedSlugs as $slug) {
        $lesson = Lesson::query()->where('slug', $slug)->withCount('contents')->first();
        expect($lesson)->not->toBeNull();
        expect($lesson->contents_count)->toBe(12);
    }
});

test('quiz runner randomizes question and option order while grading accurately', function () {
    $user = createLearnerOnPhpLaravel();
    $quiz = Quiz::query()->where('slug', 'php-level-3-oop-sql-check')->with('questions')->firstOrFail();

    $component = Livewire::actingAs($user)->test(QuizRunner::class, ['quiz' => $quiz]);

    $questionOrder = $component->get('questionOrder');
    $optionOrders = $component->get('optionOrders');

    expect($questionOrder)->toHaveCount($quiz->questions->count());
    expect(collect($questionOrder)->sort()->values()->all())
        ->toBe($quiz->questions->pluck('id')->sort()->values()->all());

    foreach ($quiz->questions as $question) {
        expect($optionOrders[$question->id] ?? [])->toHaveCount(count($question->options));
    }

    // Submit the exact correct original option index for every question regardless of display shuffle.
    $correctAnswers = [];
    foreach ($quiz->questions as $question) {
        $correctAnswers[$question->id] = $question->correct_option_index;
    }

    $component
        ->set('answers', $correctAnswers)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true)
        ->assertSet('bestPercentage', 100);

    // Retaking resets answers and reshuffles state cleanly.
    $component
        ->call('retake')
        ->assertSet('submitted', false)
        ->assertSet('answers', []);
});

test('guests are redirected from practice lab and learners can open it', function () {
    $this->get(route('practice.index'))
        ->assertRedirect(route('login'));

    $user = createLearnerOnPhpLaravel();

    $this->actingAs($user)
        ->get(route('practice.index'))
        ->assertOk()
        ->assertSee('Practice Lab')
        ->assertSeeLivewire(PracticeLab::class);
});

test('practice lab random quiz drill validates and grades answers accurately', function () {
    $user = createLearnerOnPhpLaravel();

    $component = Livewire::actingAs($user)
        ->test(PracticeLab::class, ['initialMode' => 'quiz']);

    $questionIds = $component->get('quizQuestionIds');
    expect($questionIds)->toHaveCount(5);

    // Submitting without selecting answers fails validation.
    $component
        ->call('submitQuizDrill')
        ->assertHasErrors();

    // Answering every question with its original correct_option_index yields 100%.
    $questions = QuizQuestion::query()->whereIn('id', $questionIds)->get();
    $answers = [];
    foreach ($questions as $question) {
        $answers[$question->id] = $question->correct_option_index;
    }

    $component
        ->set('quizAnswers', $answers)
        ->call('submitQuizDrill')
        ->assertHasNoErrors()
        ->assertSet('quizSubmitted', true)
        ->assertSet('quizScore', 5);

    // Starting a new drill resets submission state.
    $component
        ->call('startNewQuizDrill')
        ->assertSet('quizSubmitted', false)
        ->assertSet('quizScore', 0);
});

test('practice lab supports coding, debugging, and making code modes with deterministic validation', function () {
    $user = createLearnerOnPhpLaravel();

    $component = Livewire::actingAs($user)
        ->test(PracticeLab::class, ['initialMode' => 'debugging']);

    $exerciseId = $component->get('activeExerciseId');
    expect($exerciseId)->not->toBeNull();

    // Empty submission is rejected.
    $component
        ->set('submittedAnswer', '   ')
        ->call('checkPracticeExercise')
        ->assertHasErrors(['submittedAnswer']);

    // Pin a known debugging exercise to verify deterministic passing & hint progression.
    $debugExercise = Exercise::query()->where('slug', 'php-oop-debug-this-pointer')->firstOrFail();

    $component
        ->set('activeExerciseId', $debugExercise->id)
        ->set('revealedHintsCount', 0)
        ->call('revealNextHint')
        ->assertSet('revealedHintsCount', 1)
        ->set('submittedAnswer', '$this->xp += $points;')
        ->call('checkPracticeExercise')
        ->assertHasNoErrors()
        ->assertSet('latestPassed', true)
        ->assertSet('practiceSolvedCount', 1);

    // Switching to making code mode loads a write_code or challenge exercise.
    $component
        ->call('switchMode', 'making')
        ->assertSet('mode', 'making');

    $makingId = $component->get('activeExerciseId');
    expect($makingId)->not->toBeNull();

    $makingExercise = Exercise::query()->findOrFail($makingId);
    expect($makingExercise->type->value)->toBeIn(['write_code', 'challenge']);

    // Switching to coding mode loads a coding exercise.
    $component
        ->call('switchMode', 'coding')
        ->assertSet('mode', 'coding');

    expect($component->get('activeExerciseId'))->not->toBeNull();
});
