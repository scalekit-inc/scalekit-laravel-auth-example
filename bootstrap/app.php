<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register Scalekit middleware
        $middleware->alias([
            'scalekit.auth' => \App\Http\Middleware\ScalekitAuth::class,
            'scalekit.permission' => \App\Http\Middleware\ScalekitPermission::class,
        ]);

        // Add token refresh middleware to web group
        $middleware->web(append: [
            \App\Http\Middleware\ScalekitTokenRefresh::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
