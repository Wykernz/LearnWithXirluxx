<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LessonStepType;
use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\LessonContent;
use App\Models\Module;
use App\Services\Learning\PrerequisiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function __construct(
        private readonly PrerequisiteService $prerequisites,
    ) {}

    public function index(): View
    {
        $modules = Module::query()
            ->with('roadmapStage.learningPath')
            ->orderBy('id')
            ->get();

        $lessons = Lesson::query()
            ->with(['module.roadmapStage.learningPath', 'prerequisites'])
            ->withCount('contents')
            ->orderByDesc('id')
            ->get();

        return view('admin.lessons', [
            'modules' => $modules,
            'lessons' => $lessons,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module_id' => ['required', 'integer', 'exists:modules,id'],
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:300'],
            'estimated_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'concept_markdown' => ['required', 'string', 'max:5000'],
            'prerequisite_lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'is_required' => ['boolean'],
            'is_published' => ['boolean'],
        ]);

        $slug = Str::slug($validated['title']);
        if (Lesson::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        $lesson = DB::transaction(function () use ($validated, $slug, $request): Lesson {
            $nextSort = (int) Lesson::query()->where('module_id', $validated['module_id'])->max('sort_order') + 1;

            $lesson = Lesson::query()->create([
                'module_id' => $validated['module_id'],
                'slug' => $slug,
                'title' => trim($validated['title']),
                'summary' => trim($validated['summary']),
                'learning_objectives' => ['Understand '.trim($validated['title']).' in plain language'],
                'estimated_minutes' => $validated['estimated_minutes'],
                'is_required' => $request->boolean('is_required', true),
                'sort_order' => $nextSort,
                'is_published' => $request->boolean('is_published', true),
            ]);

            LessonContent::query()->create([
                'lesson_id' => $lesson->id,
                'step_number' => 1,
                'step_type' => LessonStepType::Concept,
                'heading' => trim($validated['title']),
                'content_markdown' => trim($validated['concept_markdown']),
            ]);

            if (! empty($validated['prerequisite_lesson_id'])) {
                $prereq = Lesson::query()->findOrFail($validated['prerequisite_lesson_id']);
                $lesson->prerequisites()->sync([$prereq->id]);
            }

            return $lesson;
        });

        return redirect()
            ->route('admin.lessons.index')
            ->with('status', "Lesson \"{$lesson->title}\" created.");
    }

    public function addPrerequisite(Request $request, Lesson $lesson): RedirectResponse
    {
        $validated = $request->validate([
            'prerequisite_lesson_id' => ['required', 'integer', 'exists:lessons,id'],
        ]);

        $candidate = Lesson::query()->findOrFail($validated['prerequisite_lesson_id']);

        if ($this->prerequisites->wouldCreateCycle($lesson, $candidate)) {
            return back()->withErrors([
                'prerequisite_lesson_id' => 'Cannot add that prerequisite because it would create a circular dependency loop.',
            ]);
        }

        $lesson->prerequisites()->syncWithoutDetaching([$candidate->id]);

        return redirect()
            ->route('admin.lessons.index')
            ->with('status', "Added prerequisite \"{$candidate->title}\" to \"{$lesson->title}\".");
    }

    public function togglePublish(Lesson $lesson): RedirectResponse
    {
        $lesson->is_published = ! $lesson->is_published;
        $lesson->save();

        return redirect()
            ->route('admin.lessons.index')
            ->with('status', "Lesson \"{$lesson->title}\" is now ".($lesson->is_published ? 'published' : 'draft').'.');
    }
}
