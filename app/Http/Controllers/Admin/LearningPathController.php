<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningPath;
use App\Models\RoadmapStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LearningPathController extends Controller
{
    public function index(): View
    {
        $paths = LearningPath::query()
            ->withCount(['stages', 'modules', 'enrollments'])
            ->orderBy('sort_order')
            ->get();

        return view('admin.paths', [
            'paths' => $paths,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'language' => ['required', 'string', 'max:60'],
            'framework' => ['required', 'string', 'max:80'],
            'tagline' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
            'estimated_weeks' => ['required', 'integer', 'min:1', 'max:104'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_published' => ['boolean'],
        ]);

        $slug = Str::slug($validated['name']);
        if (LearningPath::query()->where('slug', $slug)->exists()) {
            $slug .= '-'.Str::lower(Str::random(4));
        }

        DB::transaction(function () use ($validated, $slug, $request): void {
            $path = LearningPath::query()->create([
                'slug' => $slug,
                'name' => trim($validated['name']),
                'language' => trim($validated['language']),
                'framework' => trim($validated['framework']),
                'tagline' => trim($validated['tagline']),
                'description' => trim($validated['description']),
                'icon' => 'code-2',
                'estimated_weeks' => $validated['estimated_weeks'],
                'sort_order' => $validated['sort_order'],
                'is_published' => $request->boolean('is_published'),
            ]);

            $stageTitles = [
                1 => 'LEVEL 1 — Absolute Beginner',
                2 => 'LEVEL 2 — Programming Fundamentals',
                3 => 'LEVEL 3 — Intermediate Programming',
                4 => 'LEVEL 4 — Framework Fundamentals',
                5 => 'LEVEL 5 — Professional Development',
                6 => 'LEVEL 6 — Real-World Projects',
                7 => 'LEVEL 7 — Advanced Skills',
                8 => 'LEVEL 8 — Job Readiness',
            ];

            foreach ($stageTitles as $num => $title) {
                RoadmapStage::query()->create([
                    'learning_path_id' => $path->id,
                    'stage_number' => $num,
                    'slug' => "level-{$num}-".Str::slug(Str::after($title, '— ')),
                    'title' => $title,
                    'description' => "Stage {$num} roadmap milestones for {$path->name}.",
                    'sort_order' => $num,
                    'is_published' => true,
                ]);
            }
        });

        return redirect()
            ->route('admin.paths.index')
            ->with('status', "Learning path \"{$validated['name']}\" created with all 8 roadmap stages.");
    }

    public function update(Request $request, LearningPath $learningPath): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['required', 'string', 'max:200'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'is_published' => ['boolean'],
        ]);

        $learningPath->fill([
            'name' => trim($validated['name']),
            'tagline' => trim($validated['tagline']),
            'sort_order' => $validated['sort_order'],
            'is_published' => $request->boolean('is_published'),
        ])->save();

        return redirect()
            ->route('admin.paths.index')
            ->with('status', "Updated learning path \"{$learningPath->name}\".");
    }

    public function togglePublish(LearningPath $learningPath): RedirectResponse
    {
        $learningPath->is_published = ! $learningPath->is_published;
        $learningPath->save();

        $state = $learningPath->is_published ? 'published' : 'unpublished';

        return redirect()
            ->route('admin.paths.index')
            ->with('status', "Learning path \"{$learningPath->name}\" is now {$state}.");
    }
}
