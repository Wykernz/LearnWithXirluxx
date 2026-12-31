<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Services\AI\Professor\ProfessorPromptService;
use App\Services\Learning\PrerequisiteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TopicPromptController extends Controller
{
    public function show(
        Request $request,
        Lesson $lesson,
        PrerequisiteService $prerequisites,
        ProfessorPromptService $professorPrompt,
    ): JsonResponse {
        $user = $request->user();

        if (! $lesson->is_published && ! $user->isAdmin()) {
            abort(404);
        }

        $lesson->loadMissing(['module.roadmapStage.learningPath', 'prerequisites']);

        if (! $prerequisites->canAccessLesson($user, $lesson)) {
            return response()->json([
                'error' => 'Complete prerequisite lessons before requesting this topic prompt.',
            ], 403);
        }

        return response()->json([
            'topic' => $lesson->title,
            'module' => $lesson->module?->title,
            'professor_mode' => $professorPrompt->shouldUseProfessorMode($lesson),
            'prompt' => $professorPrompt->buildCopyableTopicPrompt($user, $lesson),
        ]);
    }
}
