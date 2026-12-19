<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProjectSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectSubmissionController extends Controller
{
    public function index(): View
    {
        $submissions = ProjectSubmission::query()
            ->with(['user', 'project.learningPath'])
            ->latest('submitted_at')
            ->get();

        return view('admin.submissions', [
            'submissions' => $submissions,
        ]);
    }

    public function review(Request $request, ProjectSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['approved', 'needs_revision', 'submitted'])],
            'reviewer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $submission->fill([
            'status' => $validated['status'],
            'reviewer_notes' => filled($validated['reviewer_notes'] ?? null) ? trim((string) $validated['reviewer_notes']) : null,
            'reviewed_at' => now(),
        ])->save();

        return redirect()
            ->route('admin.submissions.index')
            ->with('status', "Submission updated to {$submission->status}.");
    }
}
