@component('layouts.app', ['title' => $quiz->title, 'heading' => $quiz->module->roadmapStage->learningPath->name])
    <div class="space-y-4">
        <div class="flex items-center gap-2 text-xs text-ink-muted">
            <a href="{{ route('challenges.index') }}" class="hover:text-ink hover:underline">Challenges &amp; Quizzes</a>
            <span>/</span>
            <span>{{ $quiz->module->title }}</span>
        </div>

        <x-card class="space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <x-badge variant="accent">Module Assessment</x-badge>
                <x-badge variant="xp">+{{ $quiz->xp_reward }} XP</x-badge>
                <x-badge variant="neutral">Pass at {{ $quiz->passing_score_percentage }}%</x-badge>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-ink">{{ $quiz->title }}</h1>
            <p class="text-sm text-ink-secondary">{{ $quiz->description }}</p>
        </x-card>

        <livewire:quiz-runner :quiz="$quiz" />
    </div>
@endcomponent
