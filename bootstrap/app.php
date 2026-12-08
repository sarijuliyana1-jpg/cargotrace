<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Web berjalan di belakang proxy HTTPS milik hosting, jadi percaya header X-Forwarded-*
        // supaya URL yang dibuat Laravel memakai https://.
        $middleware->trustProxies(at: '*');

        $middleware->alias(['role' => EnsureRole::class]);
        $middleware->web(append: [SetLocale::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Every /api/* response is JSON with one consistent shape: {"message": "...", "errors": {...}?}
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (Throwable $e, Request $request) {
            if (!$request->is('api/*') || $e instanceof ValidationException) {
                return null; // validation errors already use the standard 422 JSON format
            }

            [$status, $message] = match (true) {
                $e instanceof AuthenticationException => [401, 'Unauthenticated.'],
                $e instanceof AuthorizationException => [403, 'This action is unauthorized.'],
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [404, 'Resource not found.'],
                $e instanceof HttpExceptionInterface => [
                    $e->getStatusCode(),
                    $e->getStatusCode() === 403 ? 'This action is unauthorized.' : ($e->getMessage() ?: 'Request could not be processed.'),
                ],
                default => [500, 'Server error.'], // never expose a stack trace to API clients
            };

            return response()->json(['message' => $message], $status);
        });
    })->create();