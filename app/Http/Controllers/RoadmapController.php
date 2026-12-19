<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Learning\RoadmapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoadmapController extends Controller
{
    public function __construct(
        private readonly RoadmapService $roadmaps,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $activePath = $user->activeLearningPath();

        if (! $activePath) {
            return redirect()
                ->route('paths.index')
                ->with('status', 'Choose your learning path first to generate your personalized 8-stage roadmap.');
        }

        $roadmap = $this->roadmaps->getRoadmapForUser($user, $activePath);

        return view('roadmap.index', [
            'roadmap' => $roadmap,
        ]);
    }
}
