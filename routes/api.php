<?php

use App\Http\Controllers\AccountAuthController;
use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\QuestionnaireApiController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\BrokerController;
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
        Route::controller(QuestionnaireInstanceController::class)->group(function () {
            Route::post('questionnaire-instances', action: 'createFromTemplate');
            Route::post('create-answers', 'submitQuestionnaire');
            Route::get('questionnaire-instances/{qnr_id}', 'show');
        });
        Route::controller(BrokerController::class)->group(function () {
            Route::post('broker/create', 'create');
            Route::get('broker/list', 'list');
        });
    });
});

// Broker API Key Authenticated Route
Route::middleware([AuthenticateBroker::class])
    ->prefix('v1')
    ->group(function (): void {
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post(uri: 'broker/create-template', action: 'brokerCreateTemplate');
        });
    });