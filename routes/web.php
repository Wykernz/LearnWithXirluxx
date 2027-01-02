<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AiSettingsController as AdminAiSettingsController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LearningPathController as AdminLearningPathController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\ProjectSubmissionController as AdminProjectSubmissionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AiTutorController;
use App\Http\Controllers\Api\TopicPromptController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\JobReadinessController;
use App\Http\Controllers\LearningPathController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ResourceLibraryController;
use App\Http\Controllers\RoadmapController;
use App\Http\Controllers\SettingsController;
use App\Models\LearningPath;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

// Public marketing / overview page
Route::get('/', static function () {
    $paths = Schema::hasTable('learning_paths')
        ? LearningPath::query()
            ->where('is_published', true)
            ->withCount('stages')
            ->orderBy('sort_order')
            ->get()
        : collect();

    return view('welcome', ['paths' => $paths]);
})->name('home');
Route::get('/resources', [ResourceLibraryController::class, 'index'])->name('resources.index');

// Guest-only authentication routes
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:register');

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

// Authenticated learner routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/paths', [LearningPathController::class, 'index'])->name('paths.index');
    Route::post('/paths/{learningPath}/enroll', [LearningPathController::class, 'enroll'])->name('paths.enroll');

    Route::get('/roadmap', [RoadmapController::class, 'index'])->name('roadmap.index');

    Route::get('/lessons', [LessonController::class, 'index'])->name('lessons.index');
    Route::get('/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
    Route::get('/lessons/{lesson}/prompt', [TopicPromptController::class, 'show'])->name('lessons.prompt');
    Route::post('/lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete');
    Route::post('/lessons/{lesson}/review', [LessonController::class, 'review'])->name('lessons.review');

    Route::get('/challenges', [ChallengeController::class, 'index'])->name('challenges.index');
    Route::get('/practice', [PracticeController::class, 'index'])->name('practice.index');
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show'])->name('quizzes.show');

    Route::get('/achievements', [GamificationController::class, 'index'])->name('achievements.index');
    Route::get('/ai-tutor', [AiTutorController::class, 'index'])->name('ai.index');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::post('/projects/{project}/milestones/{milestone}/toggle', [ProjectController::class, 'toggleMilestone'])->name('projects.milestones.toggle');
    Route::post('/projects/{project}/submit', [ProjectController::class, 'submit'])->name('projects.submit');

    Route::get('/job-readiness', [JobReadinessController::class, 'index'])->name('job-readiness.index');
    Route::post('/job-readiness/assess', [JobReadinessController::class, 'assess'])->name('job-readiness.assess');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
});

// Administrator-only routes
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/paths', [AdminLearningPathController::class, 'index'])->name('paths.index');
        Route::post('/paths', [AdminLearningPathController::class, 'store'])->name('paths.store');
        Route::put('/paths/{learningPath}', [AdminLearningPathController::class, 'update'])->name('paths.update');
        Route::post('/paths/{learningPath}/toggle-publish', [AdminLearningPathController::class, 'togglePublish'])->name('paths.toggle-publish');

        Route::get('/lessons', [AdminLessonController::class, 'index'])->name('lessons.index');
        Route::post('/lessons', [AdminLessonController::class, 'store'])->name('lessons.store');
        Route::post('/lessons/{lesson}/prerequisites', [AdminLessonController::class, 'addPrerequisite'])->name('lessons.prerequisites.store');
        Route::post('/lessons/{lesson}/toggle-publish', [AdminLessonController::class, 'togglePublish'])->name('lessons.toggle-publish');

        Route::get('/submissions', [AdminProjectSubmissionController::class, 'index'])->name('submissions.index');
        Route::post('/submissions/{submission}/review', [AdminProjectSubmissionController::class, 'review'])->name('submissions.review');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::put('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');

        Route::get('/ai-settings', [AdminAiSettingsController::class, 'index'])->name('ai-settings.index');
        Route::put('/ai-settings', [AdminAiSettingsController::class, 'update'])->name('ai-settings.update');
        Route::put('/ai-settings/models/{aiModel}', [AdminAiSettingsController::class, 'updateModel'])->name('ai-settings.models.update');
        Route::put('/ai-settings/routing/{rule}', [AdminAiSettingsController::class, 'updateRoutingRule'])->name('ai-settings.routing.update');
    });
