<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPageVisit;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hanya terima Host dari domain APP_URL (aktif di luar local/testing); cegah Host header poisoning.
        $middleware->trustHosts();

        // Deploy hook dipanggil dari GitHub Actions: tanpa token CSRF dan tetap bisa diakses saat mode perawatan.
        $middleware->validateCsrfTokens(except: ['_deploy/*']);
        $middleware->preventRequestsDuringMaintenance(except: ['_deploy/*']);

        $middleware->web(append: [
            SecurityHeaders::class,
            TrackPageVisit::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
