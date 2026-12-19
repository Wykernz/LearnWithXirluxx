<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Projects\SubmitProjectRequest;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Models\ProjectSubmission;
use App\Models\UserMilestoneProgress;
use App\Services\Projects\ProjectProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectProgressService $projectProgress,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $activePath = $user->activeLearningPath();

        if (! $activePath) {
            return redirect()
                ->route('paths.index')
                ->with('status', 'Choose your learning path first to view its real-world projects.');
        }

        $projects = Project::query()
            ->where('learning_path_id', $activePath->id)
            ->where('is_published', true)
            ->with('milestones')
            ->orderBy('sort_order')
            ->get();

        $completedMilestoneIds = UserMilestoneProgress::query()
            ->where('user_id', $user->id)
            ->pluck('project_milestone_id')
            ->flip();

        $submissionsByProjectId = ProjectSubmission::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('project_id');

        return view('projects.index', [
            'activePath' => $activePath,
            'projects' => $projects,
            'completedMilestoneIds' => $completedMilestoneIds,
            'submissionsByProjectId' => $submissionsByProjectId,
        ]);
    }

    public function show(Request $request, Project $project): View
    {
        if (! $project->is_published && ! $request->user()->isAdmin()) {
            abort(404);
        }

        $user = $request->user();
        $project->load(['learningPath', 'milestones']);

        $completedMilestoneIds = UserMilestoneProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('project_milestone_id', $project->milestones->pluck('id'))
            ->pluck('project_milestone_id')
            ->flip();

        $submission = ProjectSubmission::query()
            ->where('user_id', $user->id)
            ->where('project_id', $project->id)
            ->first();

        return view('projects.show', [
            'project' => $project,
            'completedMilestoneIds' => $completedMilestoneIds,
            'submission' => $submission,
        ]);
    }

    public function toggleMilestone(Request $request, Project $project, ProjectMilestone $milestone): RedirectResponse
    {
        abort_if($milestone->project_id !== $project->id, 404);

        $completed = $this->projectProgress->toggleMilestone($request->user(), $milestone);

        return redirect()
            ->route('projects.show', $project)
            ->with('status', $completed ? "Milestone completed: {$milestone->title}" : "Milestone unchecked: {$milestone->title}");
    }

    public function submit(SubmitProjectRequest $request, Project $project): RedirectResponse
    {
        if (! $project->is_published && ! $request->user()->isAdmin()) {
            abort(404);
        }

        $this->projectProgress->saveSubmission($request->user(), $project, $request->validated());

        return redirect()
            ->route('projects.show', $project)
            ->with('status', "Project \"{$project->title}\" submitted! It is now included in your Portfolio & Job-Readiness evaluation.");
    }
}
