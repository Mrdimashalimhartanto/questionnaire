<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\API\KtpOcrController;
use App\Http\Controllers\API\KtpOcrGeminiController;
use App\Http\Controllers\API\QuestionnaireAnswerController;
use App\Http\Controllers\API\QuestionnaireTemplateController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireInstanceController;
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
        Route::get('questionnaire-instances/{qnr_id}', 'getQuestionnaireId');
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


    // Generaete PDF With basic auth
    Route::middleware('auth.basic')->group(function (): void {
        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF');
        });

        Route::controller(KtpOcrController::class)->group(function (): void {
            Route::post('ocr/ktp', 'upload');
        });

        // Questionnaire Answers API
        Route::get('questionnaire-answer/search', [QuestionnaireAnswerController::class, 'search']);
        Route::get('questionnaire-answer/{qnr_id}', [QuestionnaireAnswerController::class, 'getByQnrId']);
    });


    // QUESTIONNAIRE TEMPLATES
    Route::get('questionnaire-templates/by-code/{template_id}', [QuestionnaireTemplateController::class, 'showByCode']);
    Route::get('questionnaire-templates', [QuestionnaireTemplateController::class, 'index']);
    Route::get('questionnaire-templates/{idOrCode}', [QuestionnaireTemplateController::class, 'show']);


    // Callbacks
    Route::post('callbacks', [CallbackController::class, 'store'])->middleware('callback.secret');
    Route::get('callbacks', [CallbackController::class, 'index']);
    Route::get('callbacks/{id}', [CallbackController::class, 'show']);
    Route::get('callbacks/by-qnr/{qnr_id}', [CallbackController::class, 'showByQnr']);

    // API OCR
    Route::post('ocr/ktp', [KtpOcrGeminiController::class, 'extract']);
});