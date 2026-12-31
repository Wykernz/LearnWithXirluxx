<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\Lesson;
use App\Models\User;
use App\Services\AI\GeminiService;
use App\Services\Api\ProblemDetailsResponder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiReviewApiController extends Controller
{
    public function store(Request $request, GeminiService $aiService): JsonResponse
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:2000'],
            'submitted_code' => ['nullable', 'string', 'max:5000'],
            'lesson_slug' => ['nullable', 'string', 'exists:lessons,slug'],
            'debug_mode' => ['nullable', 'boolean'],
            'use_parallel' => ['nullable', 'boolean'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $lesson = isset($validated['lesson_slug'])
            ? Lesson::query()->where('slug', $validated['lesson_slug'])->where('is_published', true)->first()
            : null;

        $conversation = AiConversation::query()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson?->id,
            'title' => $lesson ? "API Review: {$lesson->title}" : 'API Study Review',
            'hint_level' => 0,
            'last_message_at' => now(),
        ]);

        $result = $aiService->sendMessage(
            user: $user,
            conversation: $conversation,
            userMessage: $validated['prompt'],
            submittedCode: $validated['submitted_code'] ?? null,
            isDebugging: (bool) ($validated['debug_mode'] ?? false) || filled($validated['submitted_code'] ?? null),
            useParallel: (bool) ($validated['use_parallel'] ?? false),
        );

        if (! $result['ok']) {
            return ProblemDetailsResponder::make(
                $request,
                $result['error_code'] === 'quota_exceeded' ? 429 : 503,
                'AI Review Unavailable',
                $result['error'] ?? 'Could not complete AI review right now.',
                $result['error_code'] ?? 'ai-unavailable',
            );
        }

        return response()->json([
            'data' => [
                'conversation_id' => $conversation->id,
                'content' => $result['message']?->content,
                'structured_payload' => $result['message']?->structured_payload,
                'hint_tier' => $result['message']?->hint_tier,
            ],
            'meta' => [
                'correlation_id' => $request->attributes->get('correlation_id'),
            ],
        ]);
    }
}
