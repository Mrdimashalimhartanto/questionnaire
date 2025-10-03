<?php

use App\Http\Middleware\LogExpiredAttempt;
use App\Http\Middleware\VerifyCallbackSecret;
use Illuminate\Foundation\Application;
use App\Http\Middleware\AuthenticateBroker;
use App\Http\Middleware\BrokerApiKey;
use App\Http\Middleware\CorsMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Import Model & Observer (pastikan file observer ada di app/Observers)
use App\Models\QuestionnaireInstance;
use App\Observers\QuestionnaireInstanceObserver;

$app = Application::configure(basePath: dirname(__DIR__))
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
            'log.expired' => LogExpiredAttempt::class,
        ]);

        // Tambahkan CORS Middleware
        $middleware->append(CorsMiddleware::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();

// ---------- REGISTER OBSERVER HERE (after create) ----------
QuestionnaireInstance::observe(QuestionnaireInstanceObserver::class);

// Return application instance
return $app;
