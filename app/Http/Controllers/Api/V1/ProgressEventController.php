<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\ServiceAuditLog;
use App\Models\SpacedRepetitionCard;
use App\Models\User;
use App\Services\Gamification\StreakService;
use App\Services\Gamification\XpService;
use App\Services\Learning\MasteryGradingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgressEventController extends Controller
{
    public function show(
        Request $request,
        XpService $xpService,
        StreakService $streakService,
        MasteryGradingService $masteryGrading,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $streak = $streakService->currentFor($user);
        $dueCards = SpacedRepetitionCard::query()
            ->where('user_id', $user->id)
            ->where('next_review_at', '<=', now())
            ->count();

        return response()->json([
            'data' => [
                'total_xp' => $user->total_xp,
                'current_level' => $user->current_level,
                'level_progress' => $xpService->levelProgress($user->total_xp),
                'current_streak' => $streak->current_streak,
                'longest_streak' => $streak->longest_streak,
                'weak_concepts' => $masteryGrading->weakConceptsForUser($user),
                'due_spaced_repetition_cards' => $dueCards,
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }

    public function ingestInternalEvent(
        Request $request,
        XpService $xpService,
        StreakService $streakService,
        MasteryGradingService $masteryGrading,
    ): JsonResponse {
        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:60'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'source_service' => ['required', 'string', 'in:laravel,express,dotnet'],
            'source_type' => ['required', 'string', 'max:60'],
            'source_id' => ['nullable', 'integer'],
            'lesson_id' => ['nullable', 'integer', 'exists:lessons,id'],
            'xp_points' => ['nullable', 'integer', 'min:0', 'max:500'],
            'mastery_score' => ['nullable', 'integer', 'min:0', 'max:100'],
            'weak_concepts' => ['nullable', 'array', 'max:20'],
            'weak_concepts.*' => ['string', 'max:160'],
        ]);

        $idempotencyKey = (string) $request->attributes->get('idempotency_key');
        $correlationId = (string) $request->attributes->get('correlation_id');
        $user = User::query()->findOrFail((int) $validated['user_id']);
        $xpAwarded = 0;
        $duplicate = false;

        if (($validated['xp_points'] ?? 0) > 0) {
            $entry = $xpService->award(
                user: $user,
                idempotencyKey: $idempotencyKey,
                sourceType: $validated['source_type'],
                sourceId: isset($validated['source_id']) ? (int) $validated['source_id'] : null,
                points: (int) $validated['xp_points'],
                description: "Cross-stack event: {$validated['event_type']} ({$validated['source_service']})",
            );

            if ($entry === null) {
                $duplicate = true;
            } else {
                $xpAwarded = $entry->points;
                $streakService->recordActivity($user);
            }
        }

        if (! $duplicate && isset($validated['lesson_id'], $validated['mastery_score'])) {
            $lesson = Lesson::query()->find((int) $validated['lesson_id']);
            if ($lesson) {
                $masteryGrading->recordAssessment(
                    user: $user,
                    lesson: $lesson,
                    scorePercentage: (int) $validated['mastery_score'],
                    weakConcepts: $validated['weak_concepts'] ?? [],
                );
            }
        }

        if (! $duplicate) {
            ServiceAuditLog::query()->create([
                'actor_user_id' => $user->id,
                'service_name' => $validated['source_service'],
                'action' => $validated['event_type'],
                'resource_type' => $validated['source_type'],
                'resource_id' => isset($validated['source_id']) ? (string) $validated['source_id'] : null,
                'correlation_id' => $correlationId,
                'metadata' => [
                    'idempotency_key' => $idempotencyKey,
                    'xp_awarded' => $xpAwarded,
                ],
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'data' => [
                'accepted' => true,
                'duplicate' => $duplicate,
                'xp_awarded' => $xpAwarded,
                'total_xp' => $user->fresh()->total_xp,
                'current_level' => $user->fresh()->current_level,
            ],
            'meta' => [
                'correlation_id' => $correlationId,
            ],
        ]);
    }
}
