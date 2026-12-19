<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiTutorController extends Controller
{
    public function index(Request $request): View
    {
        $lesson = null;
        $lessonSlug = $request->query('lesson');

        if (is_string($lessonSlug) && $lessonSlug !== '') {
            $lesson = Lesson::query()
                ->where('slug', $lessonSlug)
                ->where('is_published', true)
                ->first();
        }

        return view('ai.index', [
            'initialLesson' => $lesson,
        ]);
    }
}
