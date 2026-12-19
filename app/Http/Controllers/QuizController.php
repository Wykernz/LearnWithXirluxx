<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Quiz;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function show(Request $request, Quiz $quiz): View
    {
        if (! $quiz->is_published && ! $request->user()->isAdmin()) {
            abort(404);
        }

        $quiz->load(['module.roadmapStage.learningPath', 'questions']);

        return view('exercises.quiz', [
            'quiz' => $quiz,
        ]);
    }
}
