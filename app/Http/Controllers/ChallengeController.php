<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Models\ExerciseAttempt;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Services\Learning\PrerequisiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChallengeController extends Controller
{
    public function __construct(
        private readonly PrerequisiteService $prerequisites,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $activePath = $user->activeLearningPath();

        if (! $activePath) {
            return redirect()
                ->route('paths.index')
                ->with('status', 'Select a learning path first to unlock interactive exercises and quizzes.');
        }

        $completedLessonIds = $this->prerequisites->completedLessonIdsFor($user);

        $exercises = Exercise::query()
            ->where('is_published', true)
            ->whereHas('lesson.module.roadmapStage', fn ($q) => $q->where('learning_path_id', $activePath->id))
            ->with(['lesson.module.roadmapStage', 'lesson.prerequisites'])
            ->orderBy('sort_order')
            ->get();

        $passedExerciseIds = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->where('is_correct', true)
            ->pluck('exercise_id')
            ->flip();

        $attemptCounts = ExerciseAttempt::query()
            ->where('user_id', $user->id)
            ->selectRaw('exercise_id, COUNT(*) as total')
            ->groupBy('exercise_id')
            ->pluck('total', 'exercise_id');

        $exerciseCards = $exercises->map(fn (Exercise $exercise): array => [
            'exercise' => $exercise,
            'unlocked' => $this->prerequisites->canAccessLesson($user, $exercise->lesson, $completedLessonIds),
            'passed' => $passedExerciseIds->has($exercise->id),
            'attempts' => (int) ($attemptCounts[$exercise->id] ?? 0),
        ]);

        $quizzes = Quiz::query()
            ->where('is_published', true)
            ->whereHas('module.roadmapStage', fn ($q) => $q->where('learning_path_id', $activePath->id))
            ->with(['module.roadmapStage'])
            ->withCount('questions')
            ->get();

        $bestQuizScores = QuizAttempt::query()
            ->where('user_id', $user->id)
            ->selectRaw('quiz_id, MAX(percentage) as best_pct, MAX(CASE WHEN passed THEN 1 ELSE 0 END) as has_passed')
            ->groupBy('quiz_id')
            ->get()
            ->keyBy('quiz_id');

        return view('exercises.index', [
            'activePath' => $activePath,
            'exerciseCards' => $exerciseCards,
            'quizzes' => $quizzes,
            'bestQuizScores' => $bestQuizScores,
        ]);
    }
}
