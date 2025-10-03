<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\API\KtpOcrGeminiController;
use App\Http\Controllers\API\QuestionnaireAnswerController;
use App\Http\Controllers\API\QuestionnaireTemplateController;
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
        Route::get('questionnaire-instances/{qnr_id}', 'getQuestionnaireId')->name('api.questionnaire.get');
        Route::post('create-answers', 'submitQuestionnaire')->name('api.questionnaire.submit');
    });

    Route::post('register/broker', [BrokerController::class, 'registerBroker'])->name('api.broker.register');

    Route::get('questionnaire-templates', [QuestionnaireTemplateController::class, 'index'])->name('api.templates.index');
    Route::get('questionnaire-templates/by-code/{template_id}', [QuestionnaireTemplateController::class, 'showByCode'])->name('api.templates.by_code');
    Route::get('questionnaire-templates/{idOrCode}', [QuestionnaireTemplateController::class, 'show'])->name('api.templates.show');

    Route::get('generator/pdf/download/{qnr_id}', [PDFGeneratorController::class, 'downloadPDF'])->name('api.pdf.download');

    // --------------------------------------
    // BROKER: authenticated by API key + secret
    // --------------------------------------
    Route::middleware(['broker.basic'])->group(function (): void {

        // Broker API
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post('questionnaire/create', 'brokerCreateTemplate')->name('api.broker.create_questionnaire');
            Route::get('broker/questionnaire-broker', 'listQuestionnaireByBroker')->name('api.broker.list_questionnaire');
            Route::get('broker/list', 'listbroker')->name('api.broker.list');
        });

        // Questionnaire Instance API
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::post('cancel-questionnaire/cancel/{qnr_id}', 'cancel')->name('api.broker.cancel_questionnaire');
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus')->name('api.broker.status_questionnaire');
            Route::get('questionnaire-answer/search/{qnr_id}', [QuestionnaireAnswerController::class, 'getByQnrId'])->name('api.broker.answers');
        });
    });

    // --------------------------------------
    // ADMIN: Basic Auth internal
    // --------------------------------------
    Route::middleware('auth.basic')->group(function (): void {
        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF')->name('api.pdf.generate');
        });
    });

    // --------------------------------------
    // CALLBACKS: menerima callback dari sistem eksternal
    // --------------------------------------
    Route::controller(CallbackController::class)->group(function (): void {
        Route::post('callback/receive', 'receive')->name('api.callback.receive');
    });

    // --------------------------------------
    // OCR: KTP extraction
    // --------------------------------------
    Route::post('ocr/ktp', [KtpOcrGeminiController::class, 'extract'])->name('api.ocr.ktp');

});
