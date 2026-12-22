<?php

declare(strict_types=1);

use App\Livewire\ExerciseRunner;
use App\Livewire\QuizRunner;
use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\LearningPath;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Database\Seeders\ExerciseAndQuizSeeder;
use Database\Seeders\LearningPathSeeder;
use Database\Seeders\PhpLaravelCurriculumSeeder;
use Database\Seeders\StarterPathsCurriculumSeeder;
use Livewire\Livewire;

test('exercise runner validates correct answers, hides answers on wrong tries, and unlocks progressive hints', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
    ]);

    $learner = User::factory()->create();
    $exercise = Exercise::query()->where('slug', 'php-first-script-predict-output')->firstOrFail();

    // 1. Empty / whitespace submission is rejected cleanly
    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $exercise])
        ->set('submittedAnswer', '   ')
        ->call('submit')
        ->assertHasErrors('submittedAnswer')
        ->assertSet('attemptCount', 0);

    // 2. Wrong submission fails WITHOUT revealing explanation immediately; hints unlock one by one
    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $exercise])
        ->set('submittedAnswer', 'echo "Hello Xirluxxkodo!";')
        ->call('submit')
        ->assertSet('attemptCount', 1)
        ->assertSet('latestPassed', false)
        ->assertSet('showExplanation', false)
        ->call('revealNextHint')
        ->assertSet('revealedHintsCount', 1)
        ->call('revealNextHint')
        ->assertSet('revealedHintsCount', 2)
        // 3. Correct submission passes and reveals explanation
        ->set('submittedAnswer', 'Hello Xirluxxkodo!')
        ->call('submit')
        ->assertSet('attemptCount', 2)
        ->assertSet('hasPassed', true)
        ->assertSet('latestPassed', true)
        ->assertSet('showExplanation', true);

    expect(ExerciseAttempt::query()->where('user_id', $learner->id)->where('exercise_id', $exercise->id)->count())->toBe(2)
        ->and(ExerciseAttempt::query()->where('user_id', $learner->id)->where('is_correct', true)->exists())->toBeTrue();
});

test('sandbox_pending code exercises validate deterministically and never execute untrusted code', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
    ]);

    $learner = User::factory()->create();
    $exercise = Exercise::query()->where('slug', 'php-first-script-complete-code')->firstOrFail();

    // Submitting potentially dangerous PHP code is treated strictly as text (never executed!)
    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $exercise])
        ->set('submittedAnswer', '<?php system("whoami"); ?>')
        ->call('submit')
        ->assertSet('latestPassed', false)
        // Now submit a valid solution matching deterministic checks
        ->set('submittedAnswer', "<?php\n\necho \"Ready to code!\";")
        ->call('submit')
        ->assertSet('latestPassed', true)
        ->assertSet('hasPassed', true);
});

test('learners cannot submit exercises belonging to a locked lesson', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
    ]);

    $learner = User::factory()->create();
    // Lesson 2 is locked because Lesson 1 is not completed yet
    $lockedExercise = Exercise::query()->where('slug', 'php-variables-find-error')->firstOrFail();

    Livewire::actingAs($learner)
        ->test(ExerciseRunner::class, ['exercise' => $lockedExercise])
        ->set('submittedAnswer', '4')
        ->call('submit')
        ->assertForbidden();
});

test('challenges page lists active path exercises and quizzes cleanly', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        StarterPathsCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
    ]);

    $learner = User::factory()->create();
    $phpPath = LearningPath::query()->where('slug', 'php-laravel')->firstOrFail();

    $this->actingAs($learner)->post(route('paths.enroll', $phpPath));

    $this->actingAs($learner)
        ->get(route('challenges.index'))
        ->assertOk()
        ->assertSee('Level 1 PHP Fundamentals Assessment')
        ->assertSee('Predict the Output of echo');
});

test('quiz runner grades answers accurately, requires all questions, and persists attempts', function (): void {
    $this->seed([
        LearningPathSeeder::class,
        PhpLaravelCurriculumSeeder::class,
        ExerciseAndQuizSeeder::class,
    ]);

    $learner = User::factory()->create();
    $quiz = Quiz::query()->where('slug', 'php-level-1-fundamentals-check')->with('questions')->firstOrFail();

    // Submitting with missing answers triggers validation errors
    Livewire::actingAs($learner)
        ->test(QuizRunner::class, ['quiz' => $quiz])
        ->call('submit')
        ->assertHasErrors();

    // Submit all 4 correct answers -> 100% pass
    $correctAnswers = [];
    foreach ($quiz->questions as $question) {
        $correctAnswers[$question->id] = $question->correct_option_index;
    }

    Livewire::actingAs($learner)
        ->test(QuizRunner::class, ['quiz' => $quiz])
        ->set('answers', $correctAnswers)
        ->call('submit')
        ->assertSet('submitted', true)
        ->assertSet('bestPercentage', 100);

    $attempt = QuizAttempt::query()->where('user_id', $learner->id)->where('quiz_id', $quiz->id)->firstOrFail();

    expect($attempt->score)->toBe(4)
        ->and($attempt->total_questions)->toBe(4)
        ->and($attempt->percentage)->toBe(100)
        ->and($attempt->passed)->toBeTrue();

    // Verify quiz page renders cleanly
    $this->actingAs($learner)
        ->get(route('quizzes.show', $quiz))
        ->assertOk()
        ->assertSee($quiz->title);
});
