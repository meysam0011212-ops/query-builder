<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );

        $exceptions->renderable(function (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        });

        $exceptions->renderable(function (NotFoundHttpException $e) {
            return response()->json(['message' => 'Resource not found'], 404);
        });

        $exceptions->renderable(function (MethodNotAllowedHttpException $e) {
            return response()->json(['message' => 'Method not allowed'], 405);
        });

        $exceptions->renderable(function (TooManyRequestsHttpException $e) {
            return response()->json(['message' => 'Too many requests. Please try again later.'], 429);
        });

        $exceptions->renderable(function (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Internal server error'], 500);
        });
    })->create();
