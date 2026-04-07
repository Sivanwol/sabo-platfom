<?php

use App\Http\Middleware\AssignRequestContext;
use App\Http\Middleware\AuthenticateApiKey;
use App\Http\Middleware\ConfigureDebugTooling;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogRequestLifecycle;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', 'auth:web,api']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.key' => AuthenticateApiKey::class,
        ]);

        $middleware->web(append: [
            AssignRequestContext::class,
            ConfigureDebugTooling::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->api(prepend: [
            AssignRequestContext::class,
            ConfigureDebugTooling::class,
            LogRequestLifecycle::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'status' => 'fail',
                'message' => __('api.validation_failed'),
                'data' => null,
                'errors' => $exception->errors(),
                'meta' => null,
            ], 422);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'status' => 'fail',
                'message' => __('api.unauthorized'),
                'data' => null,
                'errors' => [
                    'auth' => [__('api.unauthorized')],
                ],
                'meta' => null,
            ], 401);
        });
    })->create();
