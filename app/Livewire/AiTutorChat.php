<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Enums\AiRequestCategory;
use App\Jobs\GeneratePracticeExerciseJob;
use App\Models\AiConversation;
use App\Models\AiSetting;
use App\Models\Lesson;
use App\Services\AI\AiQuotaService;
use App\Services\AI\GeminiService;
use App\Services\AI\ModelRegistryService;
use App\Services\AI\Professor\ProfessorPromptService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class AiTutorChat extends Component
{
    public ?int $activeConversationId = null;

    public ?int $selectedLessonId = null;

    public string $prompt = '';

    public string $submittedCode = '';

    public bool $debugMode = false;

    public bool $useParallelMode = false;

    public ?string $errorBanner = null;

    public ?string $infoBanner = null;

    public function mount(?Lesson $initialLesson = null): void
    {
        $this->useParallelMode = AiSetting::current()->parallel_enabled;

        $user = Auth::user();
        if (! $user) {
            return;
        }

        if ($initialLesson) {
            $this->selectedLessonId = $initialLesson->id;
            $existing = AiConversation::query()
                ->where('user_id', $user->id)
                ->where('lesson_id', $initialLesson->id)
                ->latest('last_message_at')
                ->first();

            if ($existing) {
                $this->activeConversationId = $existing->id;
            }
        } else {
            $latest = AiConversation::query()
                ->where('user_id', $user->id)
                ->latest('last_message_at')
                ->latest('id')
                ->first();

            $this->activeConversationId = $latest?->id;
            $this->selectedLessonId = $latest?->lesson_id;
        }
    }

    public function selectConversation(int $conversationId): void
    {
        $conversation = AiConversation::query()
            ->where('id', $conversationId)
            ->where('user_id', Auth::id())
            ->first();

        abort_if($conversation === null, 404);

        $this->activeConversationId = $conversation->id;
        $this->selectedLessonId = $conversation->lesson_id;
        $this->errorBanner = null;
        $this->infoBanner = null;
    }

    public function startNewConversation(): void
    {
        $this->activeConversationId = null;
        $this->prompt = '';
        $this->submittedCode = '';
        $this->errorBanner = null;
        $this->infoBanner = null;
    }

    public function askSimplerExplanation(GeminiService $gemini): void
    {
        $this->prompt = 'Please explain the core concept of this lesson in simpler everyday language with one short analogy.';
        $this->debugMode = false;
        $this->send($gemini, category: AiRequestCategory::ProgrammingExplanation->value);
    }

    public function requestNextHint(GeminiService $gemini): void
    {
        $this->prompt = 'I am still stuck. Please give me the next level hint without jumping ahead too fast.';
        $this->send($gemini, requestNextHint: true);
    }

    public function queuePracticeExercise(AiQuotaService $quotaService): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $quota = $quotaService->check($user);
        if (! $quota['allowed']) {
            $this->errorBanner = $quota['reason'];

            return;
        }

        $conversation = $this->resolveOrCreateConversation('Extra Practice Exercise');

        GeneratePracticeExerciseJob::dispatch($user->id, $conversation->id);

        $this->errorBanner = null;
        $this->infoBanner = 'Queued a custom practice exercise! Refresh in a moment (or run your queue worker) to see it in this thread.';
    }

    public function send(GeminiService $gemini, bool $requestNextHint = false, ?string $category = null): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $this->errorBanner = null;
        $this->infoBanner = null;

        $this->validate([
            'prompt' => ['required', 'string', 'max:2000'],
            'submittedCode' => ['nullable', 'string', 'max:5000'],
        ], [
            'prompt.required' => 'Write a question or describe what you need help debugging.',
        ]);

        if (trim($this->prompt) === '') {
            $this->addError('prompt', 'Write a question or describe what you need help debugging.');

            return;
        }

        $conversation = $this->resolveOrCreateConversation($this->prompt);
        $isDebugging = $this->debugMode || filled($this->submittedCode);

        $result = $gemini->sendMessage(
            user: $user,
            conversation: $conversation,
            userMessage: $this->prompt,
            submittedCode: filled($this->submittedCode) ? $this->submittedCode : null,
            isDebugging: $isDebugging,
            requestNextHint: $requestNextHint,
            category: $category !== null ? AiRequestCategory::tryFrom($category) : null,
            useParallel: $this->useParallelMode,
        );

        if (! $result['ok']) {
            $this->errorBanner = $result['error'];

            return;
        }

        $this->prompt = '';
        $this->submittedCode = '';
    }

    private function resolveOrCreateConversation(string $seedTitle): AiConversation
    {
        $userId = Auth::id();

        if ($this->activeConversationId !== null) {
            $existing = AiConversation::query()
                ->where('id', $this->activeConversationId)
                ->where('user_id', $userId)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $lesson = $this->selectedLessonId
            ? Lesson::query()->where('id', $this->selectedLessonId)->where('is_published', true)->first()
            : null;

        $title = $lesson
            ? "Lesson: {$lesson->title}"
            : str($seedTitle)->squish()->limit(60)->toString();

        $conversation = AiConversation::query()->create([
            'user_id' => $userId,
            'lesson_id' => $lesson?->id,
            'title' => $title,
            'hint_level' => 0,
            'last_message_at' => now(),
        ]);

        $this->activeConversationId = $conversation->id;

        return $conversation;
    }

    public function render(
        AiQuotaService $quotaService,
        ProfessorPromptService $professorPrompt,
        ModelRegistryService $registry,
    ): View {
        $user = Auth::user();

        /** @var Collection<int, AiConversation> $conversations */
        $conversations = AiConversation::query()
            ->where('user_id', $user->id)
            ->latest('last_message_at')
            ->latest('id')
            ->limit(15)
            ->get();

        $activeConversation = $this->activeConversationId
            ? AiConversation::query()
                ->where('id', $this->activeConversationId)
                ->where('user_id', $user->id)
                ->with(['lesson.module.roadmapStage.learningPath', 'messages'])
                ->first()
            : null;

        $selectedLesson = $this->selectedLessonId
            ? Lesson::query()->with('module.roadmapStage.learningPath')->find($this->selectedLessonId)
            : $activeConversation?->lesson;

        $availableLessons = Lesson::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get(['id', 'title', 'slug']);

        $configuredFreeProviders = array_map(
            static fn ($provider): string => $provider->label(),
            $registry->configuredProviders(),
        );

        return view('livewire.ai-tutor-chat', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'availableLessons' => $availableLessons,
            'quota' => $quotaService->check($user),
            'modelName' => config('services.gemini.model', 'gemini-2.5-flash'),
            'parallelEnabled' => AiSetting::current()->parallel_enabled,
            'configuredFreeProviders' => $configuredFreeProviders,
            'isProfessorMode' => $professorPrompt->shouldUseProfessorMode($selectedLesson),
        ]);
    }
}
