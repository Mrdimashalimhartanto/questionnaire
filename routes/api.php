<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\API\KtpOcrGeminiController;
use App\Http\Controllers\API\QuestionnaireAnswerController;
use App\Http\Controllers\API\QuestionnaireInstanceStatusController;
use App\Http\Controllers\API\QuestionnaireTemplateController;
use App\Http\Controllers\Api\V1\QuestionnaireNotificationController;
use App\Http\Controllers\CallbackController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireInstanceController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1
|--------------------------------------------------------------------------
|
| Struktur:
| - PUBLIC:    untuk customer/FE (tanpa auth)
| - BROKER:    header X-Api-Key & X-Secret-Key (AuthenticateBroker)
| - ADMIN:     Basic Auth sekali (auth.basic.once) untuk endpoint internal
| - CALLBACKS: endpoint menerima callback dari sistem eksternal
|
*/

Route::prefix('v1')->group(function () {

    // --------------------------------------
    // PUBLIC: Customer / Frontend
    // --------------------------------------
    Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
        Route::get('questionnaire-instances/{qnr_id}', 'getQuestionnaireId');
        Route::post('create-answers', 'submitQuestionnaire');
    });


    Route::get('questionnaire-instances/{qnr_id}/status', [QuestionnaireInstanceStatusController::class, 'checkStatus']);
    Route::post('register/broker', [BrokerController::class, 'registerBroker']);
    Route::get('questionnaire-templates', [QuestionnaireTemplateController::class, 'index']);
    Route::get('questionnaire-templates/by-code/{template_id}', [QuestionnaireTemplateController::class, 'showByCode']);
    Route::get('questionnaire-templates/{idOrCode}', [QuestionnaireTemplateController::class, 'show']);

    Route::get('generator/pdf/download/{qnr_id}', [PDFGeneratorController::class, 'downloadPDF']);

    // send notification to broker when customer access expired questionnaire
    Route::post('questionnaire/notify-broker', [QuestionnaireNotificationController::class,'notifyBroker']);

    // --------------------------------------
    // BROKER: authenticated by API key + secret
    // --------------------------------------
    Route::middleware(['broker.basic'])->group(function (): void {

        // Broker API
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post('questionnaire/create', 'brokerCreateTemplate');
            Route::get('broker/questionnaire-broker', 'listQuestionnaireByBroker');
            Route::get('broker/list', 'listbroker');
        });

        // Questionnaire Instance API
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::post('cancel-questionnaire/cancel/{qnr_id}', 'cancel');
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
            Route::get('questionnaire-answer/search/{qnr_id}', [QuestionnaireAnswerController::class, 'getByQnrId']);
        });
    });

    // --------------------------------------
    // ADMIN: Basic Auth internal
    // --------------------------------------
    Route::middleware('auth.basic')->group(function (): void {
        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF');
        });
    });

    // --------------------------------------
    // CALLBACKS: menerima callback dari sistem eksternal
    // --------------------------------------
    Route::controller(CallbackController::class)->group(function (): void {
        Route::post('callback/receive', 'receive');
    });

    // --------------------------------------
    // OCR: KTP extraction
    // --------------------------------------
    Route::post('ocr/ktp', [KtpOcrGeminiController::class, 'extract']);

});
