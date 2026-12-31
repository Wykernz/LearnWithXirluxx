<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LessonProgressStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\ExerciseAttempt;
use App\Models\LearningPath;
use App\Models\Lesson;
use App\Models\ProjectSubmission;
use App\Models\User;
use App\Models\UserLessonProgress;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalUsers = User::query()->count();
        $learnerCount = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', UserRole::Learner->value))
            ->count();
        $adminCount = User::query()
            ->whereHas('role', fn ($q) => $q->where('slug', UserRole::Admin->value))
            ->count();

        $publishedPaths = LearningPath::query()->where('is_published', true)->count();
        $publishedLessons = Lesson::query()->where('is_published', true)->count();
        $completedLessonsTotal = UserLessonProgress::query()
            ->where('status', LessonProgressStatus::Completed->value)
            ->count();

        $totalExerciseAttempts = ExerciseAttempt::query()->count();
        $passedExerciseAttempts = ExerciseAttempt::query()->where('is_correct', true)->count();
        $exercisePassRate = $totalExerciseAttempts > 0
            ? (int) round(($passedExerciseAttempts / $totalExerciseAttempts) * 100)
            : 0;

        $pendingSubmissions = ProjectSubmission::query()->where('status', 'submitted')->count();
        $aiLogsToday = AiUsageLog::query()->where('created_at', '>=', now()->startOfDay())->get(['status', 'was_cached']);
        $aiCallsToday = $aiLogsToday->count();
        $aiFailuresToday = $aiLogsToday->where('status', '!=', 'success')->count();
        $aiCacheHitRate = $aiCallsToday > 0
            ? round(($aiLogsToday->where('was_cached', true)->count() / $aiCallsToday) * 100, 1)
            : 0.0;

        $recentUsers = User::query()
            ->with('role')
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'metrics' => [
                'total_users' => $totalUsers,
                'learners' => $learnerCount,
                'admins' => $adminCount,
                'published_paths' => $publishedPaths,
                'published_lessons' => $publishedLessons,
                'completed_lessons' => $completedLessonsTotal,
                'exercise_pass_rate' => $exercisePassRate,
                'pending_submissions' => $pendingSubmissions,
                'ai_calls_today' => $aiCallsToday,
                'ai_failures_today' => $aiFailuresToday,
                'ai_cache_hit_rate' => $aiCacheHitRate,
            ],
            'recentUsers' => $recentUsers,
        ]);
    }
}
