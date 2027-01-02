<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\User;
use App\Services\AI\Professor\ProfessorPromptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurriculumApiController extends Controller
{
    public function paths(Request $request): JsonResponse
    {
        $perPage = max(1, min(50, (int) $request->integer('per_page', 20)));
        $paginator = LearningPath::query()
            ->where('is_published', true)
            ->withCount('stages')
            ->orderBy('sort_order')
            ->paginate($perPage);

        return response()->json([
            'data' => $paginator->getCollection()->map(static fn (LearningPath $path): array => [
                'id' => $path->id,
                'slug' => $path->slug,
                'name' => $path->name,
                'language' => $path->language,
                'framework' => $path->framework,
                'tagline' => $path->tagline,
                'estimated_weeks' => $path->estimated_weeks,
                'stages_count' => $path->stages_count,
            ])->values(),
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
                'pagination' => [
                    'page' => $paginator->currentPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'last_page' => $paginator->lastPage(),
                ],
            ],
        ]);
    }

    public function roadmap(Request $request, LearningPath $learningPath): JsonResponse
    {
        if (! $learningPath->is_published) {
            abort(404);
        }

        $learningPath->load([
            'stages' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'stages.modules' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
            'stages.modules.lessons' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
        ]);

        return response()->json([
            'data' => [
                'slug' => $learningPath->slug,
                'name' => $learningPath->name,
                'language' => $learningPath->language,
                'framework' => $learningPath->framework,
                'description' => $learningPath->description,
                'stages' => $learningPath->stages->map(static fn ($stage): array => [
                    'stage_number' => $stage->stage_number,
                    'slug' => $stage->slug,
                    'title' => $stage->title,
                    'description' => $stage->description,
                    'modules' => $stage->modules->map(static fn ($module): array => [
                        'slug' => $module->slug,
                        'title' => $module->title,
                        'description' => $module->description,
                        'lessons' => $module->lessons->map(static fn (Lesson $lesson): array => [
                            'slug' => $lesson->slug,
                            'title' => $lesson->title,
                            'summary' => $lesson->summary,
                            'estimated_minutes' => $lesson->estimated_minutes,
                            'is_required' => $lesson->is_required,
                        ])->values(),
                    ])->values(),
                ])->values(),
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }

    public function lesson(Request $request, Lesson $lesson, ProfessorPromptService $professorPrompt): JsonResponse
    {
        if (! $lesson->is_published) {
            abort(404);
        }

        $lesson->load([
            'module.roadmapStage.learningPath',
            'contents' => fn ($q) => $q->orderBy('step_number'),
            'exercises' => fn ($q) => $q->where('is_published', true)->orderBy('sort_order'),
        ]);

        /** @var ?User $user */
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $lesson->id,
                'slug' => $lesson->slug,
                'title' => $lesson->title,
                'summary' => $lesson->summary,
                'learning_objectives' => $lesson->learning_objectives,
                'estimated_minutes' => $lesson->estimated_minutes,
                'module' => [
                    'slug' => $lesson->module->slug,
                    'title' => $lesson->module->title,
                ],
                'path' => [
                    'slug' => $lesson->module->roadmapStage->learningPath->slug,
                    'name' => $lesson->module->roadmapStage->learningPath->name,
                ],
                'contents' => $lesson->contents->map(static fn ($step): array => [
                    'step_number' => $step->step_number,
                    'step_type' => $step->step_type->value,
                    'heading' => $step->heading,
                    'content_markdown' => $step->content_markdown,
                    'code_snippet' => $step->code_snippet,
                    'code_language' => $step->code_language,
                    'expected_output' => $step->expected_output,
                ])->values(),
                'exercises' => $lesson->exercises->map(static fn ($ex): array => [
                    'slug' => $ex->slug,
                    'title' => $ex->title,
                    'type' => $ex->type->value,
                    'difficulty' => $ex->difficulty->value,
                    'problem_description' => $ex->problem_description,
                    'starter_code' => $ex->starter_code,
                    'hints' => $ex->hints,
                ])->values(),
                'copyable_prompt' => $user ? $professorPrompt->buildCopyableTopicPrompt($user, $lesson) : null,
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }

    public function resources(Request $request): JsonResponse
    {
        $category = trim((string) $request->query('category', ''));
        $pathSlug = trim((string) $request->query('path', ''));

        $items = collect((array) config('official_resources', []))
            ->when($category !== '', fn ($collection) => $collection->where('category', $category))
            ->when($pathSlug !== '', fn ($collection) => $collection->filter(
                static fn (array $item): bool => in_array($pathSlug, $item['paths'] ?? [], true),
            ))
            ->values();

        return response()->json([
            'data' => $items->all(),
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
                'total' => $items->count(),
            ],
        ]);
    }
}
