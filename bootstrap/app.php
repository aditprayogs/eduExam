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
    ->withMiddleware(function (Middleware $middleware) {

        // ── Alias middleware ──────────────────────────────────────────────
        $middleware->alias([
            'super_admin'         => \App\Http\Middleware\EnsureSuperAdmin::class,
            'admin'               => \App\Http\Middleware\EnsureAdmin::class,
            'participant.session' => \App\Http\Middleware\EnsureParticipantSession::class,
        ]);

        // ── Kecualikan CSRF untuk endpoint violation (fetch dari browser) ─
        $middleware->validateCsrfTokens(except: [
            'exam/violation',
            'exam/answer',
            'exam/heartbeat',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Custom error page untuk 403
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpException $e, $request) {
            if ($e->getStatusCode() === 403) {
                return response()->view('errors.403', ['message' => $e->getMessage()], 403);
            }
        });
    })
    ->create();