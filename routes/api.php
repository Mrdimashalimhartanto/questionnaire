<?php

use Illuminate\Support\Facades\Route;

// Controllers
use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\API\CallbackController;
use App\Http\Controllers\API\CancelQuestionnaireController;
use App\Http\Controllers\API\HealthCheckController;
use App\Http\Controllers\API\KtpOcrGeminiController;
use App\Http\Controllers\API\QuestionnaireAnswerController;
use App\Http\Controllers\API\QuestionnaireInstanceStatusController;
use App\Http\Controllers\API\QuestionnaireTemplateController;
use App\Http\Controllers\API\QuestionnaireNotificationController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireInstanceController;

/*
|--------------------------------------------------------------------------
| API v1 Routes
|--------------------------------------------------------------------------
|
| Struktur route:
| - PUBLIC:    untuk customer/frontend tanpa autentikasi
| - BROKER:    pakai X-Api-Key & X-Secret-Key (middleware broker.basic)
| - ADMIN:     pakai Basic Auth sekali (auth.basic.once)
| - CALLBACKS: endpoint menerima callback dari sistem eksternal
|
*/

Route::prefix('v1')->group(function () {

    // --------------------------------------------------
    // HEALTH CHECK — general & per-scope (PUBLIC)
    // --------------------------------------------------
    Route::controller(HealthCheckController::class)->group(function (): void {
        // General
        Route::get('health', 'index');  // full status (db/cache/storage/time)
        Route::get('ping', 'ping');     // simple pong

        // Scope non-protected
        Route::get('health/public', 'public');
        Route::get('health/callbacks', 'callbacks');
        Route::get('health/ocr', 'ocr');
    });

    // --------------------------------------------------
    // PUBLIC — Customer / Frontend (no auth)
    // --------------------------------------------------
    Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
        Route::get('questionnaire-instances/{qnr_id}', 'getQuestionnaireId');
        Route::post('create-answers', 'submitQuestionnaire');
        Route::post('questionnaire-instance/{qnr_id}/reissue', [QuestionnaireInstanceController::class, 'reissue']);
    });

    Route::get('questionnaire-instances/{qnr_id}/status', [QuestionnaireInstanceStatusController::class, 'checkStatus']);

    // Register Broker
    Route::post('register/broker', [BrokerController::class, 'registerBroker']);

    Route::get('questionnaire-templates', [QuestionnaireTemplateController::class, 'index']);
    Route::get('questionnaire-templates/by-code/{template_id}', [QuestionnaireTemplateController::class, 'showByCode']);
    Route::get('questionnaire-templates/{idOrCode}', [QuestionnaireTemplateController::class, 'show']);
    Route::get('generator/pdf/download/{qnr_id}', [PDFGeneratorController::class, 'downloadPDF']);

    // 🔔 Notifikasi broker saat questionnaire expired
    Route::post('questionnaire/notify-broker', [QuestionnaireNotificationController::class, 'notifyBroker']);
    Route::post('questionnaire/notify-broker-email', [QuestionnaireNotificationController::class, 'notifyBrokerEmail']);

    // --------------------------------------------------
    // BROKER — pakai middleware AuthenticateBroker
    // --------------------------------------------------
    Route::middleware(['broker.basic'])->group(function (): void {

        // Health (protected)
        Route::get('health/broker', [HealthCheckController::class, 'broker']);

        // Broker API
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post('questionnaire/create', 'brokerCreateTemplate');
            Route::get('broker/questionnaire-broker', 'listQuestionnaireByBroker');
            Route::get('broker/list', 'listbroker');
        });

        // Questionnaire Instance API
        Route::controller(CancelQuestionnaireController::class)->group(function (): void {
            Route::post('cancel-questionnaire/cancel/{qnr_id}', 'cancel')
                ->name('api.cancel-questionnaire');
        });
        
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
        });

        // Questionnaire Answer API
        Route::get('questionnaire-answer/search/{qnr_id}', [QuestionnaireAnswerController::class, 'getByQnrId']);
    });

    // --------------------------------------------------
    // ADMIN — Internal Basic Auth
    // --------------------------------------------------
    Route::middleware('auth.basic')->group(function (): void {

        // Health (protected)
        Route::get('health/admin', [HealthCheckController::class, 'admin']);

        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF');
        });
    });

    // --------------------------------------------------
    // CALLBACKS — Menerima callback dari sistem eksternal
    // --------------------------------------------------
    Route::controller(CallbackController::class)->group(function (): void {
        Route::post('callback/receive', 'receive');
    });

    // --------------------------------------------------
    // OCR — KTP Extraction
    // --------------------------------------------------
    Route::post('ocr/ktp', [KtpOcrGeminiController::class, 'extract']);
});
