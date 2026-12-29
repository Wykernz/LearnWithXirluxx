<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\AiRequestCategory;
use App\Models\AiConversation;
use App\Models\User;
use App\Services\AI\GeminiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GeneratePracticeExerciseJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 10;

    public function __construct(
        public readonly int $userId,
        public readonly int $conversationId,
    ) {}

    public function handle(GeminiService $gemini): void
    {
        $user = User::query()->find($this->userId);
        $conversation = AiConversation::query()
            ->where('id', $this->conversationId)
            ->where('user_id', $this->userId)
            ->first();

        if (! $user || ! $conversation) {
            return;
        }

        $gemini->sendMessage(
            user: $user,
            conversation: $conversation,
            userMessage: 'Generate one short, beginner-friendly extra practice exercise based on my current lesson. Include the problem statement, expected output, and one gentle hint—do not reveal the final answer yet.',
            submittedCode: null,
            isDebugging: false,
            requestNextHint: false,
            category: AiRequestCategory::QuizGeneration,
        );
    }
}
