<?php

use App\Http\Middleware\LogExpiredAttempt;
use App\Http\Middleware\VerifyCallbackSecret;
use Illuminate\Foundation\Application;
use App\Http\Middleware\AuthenticateBroker;
use App\Http\Middleware\BrokerApiKey;
use App\Http\Middleware\CorsMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'broker.basic' => AuthenticateBroker::class,
            'broker.api' => BrokerApiKey::class,
            'callback.secret' => VerifyCallbackSecret::class,
            'log.expired' => LogExpiredAttempt::class
        ]);

        // ✅ Tambahkan CORS Middleware di sini
        $middleware->append(CorsMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
