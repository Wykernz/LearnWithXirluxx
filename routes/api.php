<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AiReviewApiController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\CurriculumApiController;
use App\Http\Controllers\Api\V1\ProgressEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    // Public health & discovery
    Route::get('/health', static fn () => response()->json([
        'status' => 'ok',
        'service' => 'codequest-laravel',
        'version' => 'v1',
    ]));

    // Stateless JWT authentication
    Route::post('/auth/token', [AuthTokenController::class, 'store'])->middleware('throttle:login');

    // Public read-only curriculum catalog (consumed by Next.js SSR/ISR)
    Route::get('/paths', [CurriculumApiController::class, 'paths']);
    Route::get('/roadmaps/{learningPath:slug}', [CurriculumApiController::class, 'roadmap']);
    Route::get('/lessons/{lesson:slug}', [CurriculumApiController::class, 'lesson']);
    Route::get('/resources', [CurriculumApiController::class, 'resources']);

    // JWT-protected learner endpoints
    Route::middleware('api.jwt')->group(function (): void {
        Route::get('/auth/me', [AuthTokenController::class, 'me']);
        Route::get('/progress', [ProgressEventController::class, 'show']);
        Route::post('/ai/review', [AiReviewApiController::class, 'store']);
    });

    // HMAC-signed, idempotent service-to-service event receiver
    Route::post('/internal/progress-events', [ProgressEventController::class, 'ingestInternalEvent'])
        ->middleware('api.internal');
});
