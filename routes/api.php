<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\API\KtpOcrController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireInstanceController;
use App\Http\Middleware\AuthenticateBroker;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware('auth.basic')->group(function () {
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::get(uri: 'questionnaire-instances/{qnr_id}', action: 'getQuestionnaireId');
            Route::post(uri: 'create-answers', action: 'submitQuestionnaire');
            Route::post(uri: 'cancel-questionnaire/cancel/{qnr_id}', action: 'cancel'); // ✅ route ini juga kena auth
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
        });
        Route::controller(BrokerController::class)->group(function () {
            Route::post('broker/register', 'create');
            Route::get('broker/list', 'list');
            Route::post('broker/login', 'login');
        });
        Route::controller(PDFGeneratorController::class)->group(function () {
            Route::post('generator/pdf', 'generatePDF');
            Route::get('generator/pdf/download/{qnr_id}', 'downloadPDF');
        });
        Route::controller(KtpOcrController::class)->group(function () {
            Route::post('ocr/ktp', 'upload');
        });
    });
});

// Broker API Key Authenticated Route
Route::middleware([AuthenticateBroker::class])
    ->prefix('v1')
    ->group(function (): void {
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post(uri: 'questionnaire/create', action: 'brokerCreateTemplate');
            Route::get('broker/questionnaire-broker', 'listByBroker');
        });
    });

// Route Callback 
// Route::prefix('v1')->group(function () {
//     // Endpoint callback untuk menerima hasil pengisian questionnaire
//     Route::post('/callbacks', [CallbackController::class, 'store'])
//         ->middleware('callback.secret');

//     // Endpoint untuk lihat semua callback (opsional, bisa diakses frontend)
//     Route::get('/callbacks', [CallbackController::class, 'index']);
//     Route::get('/callbacks/{id}', [CallbackController::class, 'show']);
//     Route::get('/callbacks/by-qnr/{qnr_id}', [CallbackController::class, 'showByQnr']);

// });