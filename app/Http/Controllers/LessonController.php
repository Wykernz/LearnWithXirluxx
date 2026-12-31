<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Services\AI\Professor\ProfessorPromptService;
use App\Services\Learning\LessonProgressService;
use App\Services\Learning\PrerequisiteService;
use App\Services\Learning\RoadmapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function __construct(
        private readonly RoadmapService $roadmaps,
        private readonly PrerequisiteService $prerequisites,
        private readonly LessonProgressService $progressService,
        private readonly ProfessorPromptService $professorPrompt,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $activePath = $user->activeLearningPath();

        if (! $activePath) {
            return redirect()
                ->route('paths.index')
                ->with('status', 'Select a learning path to view your structured lessons.');
        }

        $roadmap = $this->roadmaps->getRoadmapForUser($user, $activePath);

        return view('learning.index', [
            'roadmap' => $roadmap,
        ]);
    }

    public function show(Request $request, Lesson $lesson): View|RedirectResponse
    {
        $user = $request->user();

        if (! $lesson->is_published && ! $user->isAdmin()) {
            abort(404);
        }

        $lesson->load([
            'module.roadmapStage.learningPath',
            'contents' => fn ($q) => $q->orderBy('step_number'),
            'prerequisites' => fn ($q) => $q->where('is_published', true),
            'exercises' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'exercises.testCases',
        ]);

        if (! $this->prerequisites->canAccessLesson($user, $lesson)) {
            $missing = $this->prerequisites->missingPrerequisites($user, $lesson)
                ->pluck('title')
                ->implode(', ');

            return redirect()
                ->route('roadmap.index')
                ->with('warning', "This lesson is locked until you complete: {$missing}.");
        }

        $progress = $this->progressService->recordOpen($user, $lesson);
        $neighbors = $this->roadmaps->getNeighborLessons($lesson);
        $canAccessNext = $neighbors['next'] !== null
            && $this->prerequisites->canAccessLesson($user, $neighbors['next']);

        return view('learning.show', [
            'lesson' => $lesson,
            'progress' => $progress,
            'previousLesson' => $neighbors['previous'],
            'nextLesson' => $neighbors['next'],
            'canAccessNext' => $canAccessNext,
            'copyableTopicPrompt' => $this->professorPrompt->buildCopyableTopicPrompt($user, $lesson),
        ]);
    }

    public function complete(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();

        if (! $this->prerequisites->canAccessLesson($user, $lesson)) {
            abort(403, 'Complete prerequisite lessons before completing this lesson.');
        }

        $this->progressService->markCompleted($user, $lesson);
        $neighbors = $this->roadmaps->getNeighborLessons($lesson);

        $message = "Completed \"{$lesson->title}\"! Your progress has been saved.";

        if ($neighbors['next'] !== null && $this->prerequisites->canAccessLesson($user, $neighbors['next'])) {
            return redirect()
                ->route('lessons.show', $neighbors['next'])
                ->with('status', "{$message} Next lesson unlocked.");
        }

        return redirect()
            ->route('lessons.show', $lesson)
            ->with('status', $message);
    }

    public function review(Request $request, Lesson $lesson): RedirectResponse
    {
        $user = $request->user();

        if (! $this->prerequisites->canAccessLesson($user, $lesson)) {
            abort(403, 'Complete prerequisite lessons first.');
        }

        $progress = $this->progressService->recordReview($user, $lesson);

        return redirect()
            ->route('lessons.show', $lesson)
            ->with('status', "Review #{$progress->review_count} recorded. Your completed progress remains intact.");
    }
}
