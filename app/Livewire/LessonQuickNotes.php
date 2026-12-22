<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Lesson;
use App\Models\UserLessonNote;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;

class LessonQuickNotes extends Component
{
    public int $lessonId;

    public string $content = '';

    public bool $saved = false;

    public function mount(Lesson $lesson): void
    {
        $this->lessonId = $lesson->id;

        $note = UserLessonNote::query()
            ->where('user_id', Auth::id())
            ->where('lesson_id', $this->lessonId)
            ->first();

        $this->content = $note?->content ?? '';
    }

    public function save(): void
    {
        $this->validate([
            'content' => ['nullable', 'string', 'max:5000'],
        ]);

        UserLessonNote::query()->updateOrCreate(
            [
                'user_id' => Auth::id(),
                'lesson_id' => $this->lessonId,
            ],
            [
                'content' => trim($this->content) === '' ? null : $this->content,
            ]
        );

        $this->saved = true;
    }

    public function updatedContent(): void
    {
        $this->saved = false;
    }

    public function render(): View
    {
        return view('livewire.lesson-quick-notes');
    }
}
