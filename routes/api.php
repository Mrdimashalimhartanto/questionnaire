<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\API\KtpOcrController;
use App\Http\Controllers\API\QuestionnaireTemplateController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireInstanceController;
use App\Http\Middleware\AuthenticateBroker;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|-------------------------------------------------------------------------- 
| Struktur:
| - PUBLIC:    untuk customer/FE (tanpa auth)
| - BROKER:    header X-Api-Key & X-Secret-Key (AuthenticateBroker)
| - ADMIN:     Basic Auth sekali (auth.basic.once) untuk endpoint internal
| - CALLBACKS: endpoint menerima callback dari sistem eksternal
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {
    Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
        // Detail questionnaire berdasarkan QNR
        Route::get('questionnaire-instances/{qnr_id}', 'getQuestionnaireId');
        // Submit jawaban questionnaire
        Route::post('create-answers', 'submitQuestionnaire');
    });

    /**
     * =========================================
     * BROKER (Header X-Api-Key, X-Secret-Key)
     * =========================================
     * Gunakan middleware AuthenticateBroker untuk validasi API key & secret key.
     */
    Route::middleware(['broker.basic'])->group(function (): void {

        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post('questionnaire/create', 'brokerCreateTemplate');
            Route::get('broker/questionnaire-broker', 'listQuestionnaireByBroker');
            Route::get('broker/list', 'listbroker');
        });

        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::post('cancel-questionnaire/cancel/{qnr_id}', 'cancel');
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
        });
    });

    // Register Broker
    Route::post('register/broker', [BrokerController::class, 'registerBroker']);


    // Download PDF 
    Route::get('generator/pdf/download/{qnr_id}', [PDFGeneratorController::class, 'downloadPDF']);

    Route::prefix('v1')->group(function () {

        // --- paling spesifik dulu (by code) ---
        Route::get(
            'questionnaire-templates/by-code/{template_id}',
            [QuestionnaireTemplateController::class, 'showByCode']
        )->where('template_id', '[A-Za-z0-9._\-]+');

        // --- auto detect: angka = id, selain itu = code ---
        Route::get(
            'questionnaire-templates/{idOrCode}',
            [QuestionnaireTemplateController::class, 'showAuto']
        )->where('idOrCode', '[A-Za-z0-9._\-]+');

        // --- query (?template_id=...) atau listing ---
        Route::get(
            'questionnaire-templates',
            [QuestionnaireTemplateController::class, 'index']
        );
    });





    Route::middleware('auth.basic')->group(function (): void {
        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF');
        });

        Route::controller(KtpOcrController::class)->group(function (): void {
            Route::post('ocr/ktp', 'upload');
        });
    });




    // Callbacks
    Route::post('callbacks', [CallbackController::class, 'store'])->middleware('callback.secret');
    Route::get('callbacks', [CallbackController::class, 'index']);
    Route::get('callbacks/{id}', [CallbackController::class, 'show']);
    Route::get('callbacks/by-qnr/{qnr_id}', [CallbackController::class, 'showByQnr']);
});