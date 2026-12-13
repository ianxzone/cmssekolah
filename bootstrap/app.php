<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\InstallMiddleware::class);
        $middleware->append(\App\Http\Middleware\SecurityFirewallMiddleware::class);
        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);
        $middleware->append(\App\Http\Middleware\CheckRedirects::class);
        $middleware->append(\App\Http\Middleware\CaptureUtmParameters::class);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            'mcp.auth' => \App\Http\Middleware\McpAuthMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'mcp',
            'api/analytics/track-event',
        ]);

        $middleware->redirectTo(
            guests: fn () => route('admin.login'),
            users: fn () => route('admin.dashboard')
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
