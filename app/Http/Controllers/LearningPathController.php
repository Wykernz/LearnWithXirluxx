<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\LearningPath;
use App\Services\Learning\RoadmapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LearningPathController extends Controller
{
    public function __construct(
        private readonly RoadmapService $roadmaps,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $activePath = $user->activeLearningPath();

        $paths = LearningPath::query()
            ->published()
            ->withCount([
                'stages' => fn ($q) => $q->where('is_published', true),
                'modules' => fn ($q) => $q->where('modules.is_published', true),
            ])
            ->with([
                'stages.modules.lessons' => fn ($q) => $q->where('is_published', true),
            ])
            ->get();

        return view('roadmap.paths', [
            'paths' => $paths,
            'activePath' => $activePath,
        ]);
    }

    public function enroll(Request $request, LearningPath $learningPath): RedirectResponse
    {
        if (! $learningPath->is_published) {
            abort(404);
        }

        $this->roadmaps->enrollUser($request->user(), $learningPath);

        return redirect()
            ->route('roadmap.index')
            ->with('status', "Active learning path set to {$learningPath->name}. Let's start learning!");
    }
}
