<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'setLocale' => SetLocale::class,
        ]);
    })
    ->withExceptions(function ($exceptions) {
        $exceptions->render(function (Throwable $e, $request) {

            if ($request->is('api/*')) {
                return response()->json([
                    'error' => [
                        'code' => 'SERVER_ERROR',
                        'message' => $e->getMessage(),
                    ]
                ], 500);
            }

        });
    })->create();
