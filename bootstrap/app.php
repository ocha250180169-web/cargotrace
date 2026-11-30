<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (\Illuminate\Http\Request $request, \Throwable $exception): bool => $request->is('api', 'api/*')
                || $request->expectsJson()
        );
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $exception, \Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => (object) [],
            ], 401);
        });
        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $exception, \Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return response()->json([
                'message' => $exception->getMessage() ?: 'This action is unauthorized.',
                'errors' => (object) [],
            ], 403);
        });
        $exceptions->render(function (\Illuminate\Validation\ValidationException $exception, \Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return response()->json([
                'message' => $exception->getMessage(),
                'errors' => $exception->errors(),
            ], 422);
        });
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $exception, \Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            return response()->json([
                'message' => $exception->getMessage() ?: 'The request could not be completed.',
                'errors' => (object) [],
            ], $exception->getStatusCode(), $exception->getHeaders());
        });
        $exceptions->render(function (\Throwable $exception, \Illuminate\Http\Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $message = config('app.debug')
                ? $exception->getMessage()
                : 'An unexpected error occurred.';
            return response()->json([
                'message' => $message,
                'errors' => (object) [],
            ], 500);
        });
    })->create();
