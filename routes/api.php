<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\QuestionnaireApiController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\PDFGeneratorController;
use App\Http\Controllers\QuestionnaireAnswerController;
use App\Http\Controllers\QuestionnaireController;
use App\Http\Controllers\QuestionnaireInstanceController;
use App\Http\Middleware\AuthenticateBroker;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::controller(UserController::class)->group(function () {
        Route::post('register', 'register');
        Route::post('login', 'login');
    });
    Route::middleware('auth.basic')->group(function () {
        Route::controller(QuestionnaireAPIController::class)->group(function () {
            Route::post('add-questionnaires', 'store');
            Route::get('all-questionnaires', 'index');
            Route::get('questionnaires/{questionnaire_id}', 'showQuestionnaireID');
        });
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::get(uri: 'questionnaire-instances/{qnr_id}', action: 'getQuestionnaireId');
            Route::post(uri: 'create-answers', action: 'submitQuestionnaire');
            Route::post(uri: 'cancel-questionnaire/cancel/{qnr_id}', action: 'cancel'); // ✅ route ini juga kena auth
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
        });
        Route::controller(QuestionnaireController::class)->group(function () {
            Route::get('questionnaire-templates/{template_id}', [QuestionnaireController::class, 'getTemplateById']);
        });
        Route::controller(QuestionnaireAnswerController::class)->group(function () {
            Route::get('questionnaire-answers/{qnr_id}', [QuestionnaireAnswerController::class, 'getByQnrId']);
        });
        // Broker base
        Route::controller(BrokerController::class)->group(function () {
            Route::post('broker/create-broker', 'create');
            Route::get('broker/list', 'list');
        });

        // api generate pdf and download
        Route::controller(PDFGeneratorController::class)->group(function () {
            Route::post('generator/pdf', 'generatePDF');
            Route::get('generator/pdf/download/{qnr_id}', 'downloadPDF');
        });
    });
});

// Broker API Key Authenticated Route
Route::middleware([AuthenticateBroker::class])
    ->prefix('v1')
    ->group(function (): void {
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post(uri: 'questionnaire/create', action: 'brokerCreateTemplate');
            Route::get('broker/status-template-questionnaire/{qnr_id}', 'checkTemplateQuestionnaire');
            Route::get('broker/all-templates', 'getAllTemplates');
            Route::get('broker/list-questionnaire-by-broker', 'listByBroker');
            Route::get('broker/questionnaire-answers/{qnr_id}', 'getQuestionnaireAnswers');
            Route::get('broker/inquiry-questionnaire/{qnr_id}', 'inquiryQuestionnaire');
        });
    });