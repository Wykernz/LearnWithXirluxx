<?php

declare(strict_types=1);

use App\Http\Middleware\ApiCorrelationAndCors;
use App\Http\Middleware\AuthenticateApiJwt;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\VerifyInternalWebhookSignature;
use App\Services\Api\ProblemDetailsResponder;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SecurityHeaders::class);

        $middleware->api(prepend: [
            ApiCorrelationAndCors::class,
        ]);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'api.jwt' => AuthenticateApiJwt::class,
            'api.internal' => VerifyInternalWebhookSignature::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dashboard');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                return ProblemDetailsResponder::make(
                    $request,
                    422,
                    'Validation Failed',
                    'One or more fields failed validation.',
                    'validation',
                    $e->errors(),
                );
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                return ProblemDetailsResponder::make(
                    $request,
                    $e->getStatusCode(),
                    $e->getMessage() ?: 'HTTP Error',
                    $e->getMessage() ?: 'The request could not be completed.',
                    'http-'.$e->getStatusCode(),
                );
            }
        });
    })->create();
