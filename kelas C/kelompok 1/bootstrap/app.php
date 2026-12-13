<?php

use App\Http\Middleware\CekAdmin;
use App\Http\Middleware\CekLogin;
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
            'cek.login' => CekLogin::class,
            'cek.admin' => CekAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        error_reporting(error_reporting() & ~E_DEPRECATED);

        $exceptions->dontReportWhen(function (\Throwable $e): bool {
            return $e instanceof \ErrorException && $e->getSeverity() === E_DEPRECATED;
        });
    })->create();