<?php

use Illuminate\Console\Scheduling\Schedule;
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
        $middleware->alias([
            'admin.auth' => \App\Http\Middleware\AdminAuthenticate::class,
        ]);

        // Public pages: serve a cached copy before session/DB work, then rate-limit the rest
        // per IP so bursts get 429 instead of exhausting PHP workers / DB connections.
        $middleware->web(
            prepend: [\App\Http\Middleware\CachePublicPages::class],
            append: ['throttle:web-pages'],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Database out of connections / unreachable under load: answer "busy, retry" (429)
        // with a branded page or JSON instead of a generic 500.
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            $isDbOverload = ($e instanceof \Illuminate\Database\QueryException || $e instanceof \PDOException)
                && preg_match('/Too many connections|max_user_connections|max_connections|\[1040\]|\[1203\]|\[2002\]|\[2006\]|server has gone away|Connection refused/i', $e->getMessage());

            if (!$isDbOverload) {
                return null;
            }

            \Illuminate\Support\Facades\Log::warning('Database busy, answered 429: ' . $e->getMessage());
            $headers = ['Retry-After' => '10'];

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 0,
                    'message' => 'The server is busy right now. Please try again in a few seconds.',
                ], 429, $headers);
            }

            return response()->view('errors.429', [], 429, $headers);
        });
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('swap:sync-catalog')->everyFifteenMinutes()->withoutOverlapping();
    })
    ->create();
