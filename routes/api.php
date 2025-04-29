<?php

use App\Http\Controllers\API\QuestionnaireApiController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\QuestionnaireInstanceController;
use App\Http\Middleware\AuthenticateBroker;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    /**
     * 🔐 Auth Routes (Public)
     * POST /v1/register
     * POST /v1/login
     */
    Route::controller(UserController::class)->group(function () {
        Route::post('register', 'register');
        Route::post('login', 'login');
    });

    /**
     * 🔒 Protected Routes (Require Basic Auth)
     */
    Route::middleware('auth.basic')->group(function () {

        /**
         * 📋 Questionnaire Template Routes
         * GET  /v1/all-questionnaires
         * POST /v1/add-questionnaires
         * GET  /v1/questionnaires/{questionnaire_id}
         */
        Route::controller(QuestionnaireAPIController::class)->group(function () {
            Route::post('add-questionnaires', 'store');
            Route::get('all-questionnaires', 'index');
            Route::get('questionnaires/{questionnaire_id}', 'showQuestionnaireID');
        });

        /**
         * 🧾 Questionnaire Instance Routes
         * POST /v1/questionnaire-instances
         * POST /v1/create-answers
         * GET  /v1/questionnaire-instances/{qnr_id}
         */
        Route::controller(QuestionnaireInstanceController::class)->group(function () {
            Route::post('questionnaire-instances', 'createFromTemplate');
            Route::post('create-answers', 'submitQuestionnaire');
            Route::get('questionnaire-instances/{qnr_id}', 'show');
        });

        /**
         * 🤝 Broker Routes
         * POST /v1/broker/create
         * GET  /v1/broker/list
         */
        Route::controller(BrokerController::class)->group(function () {
            Route::post('broker/create', 'create');
            Route::get('broker/list', 'list');
        });

        /**
         * 👤 User Routes
         * GET  /v1/users
         * POST /v1/logout
         */
        // Route::controller(UserController::class)->group(function () {
        //     Route::get('users', 'fetch');
        //     Route::post('logout', 'logout');
        // });
    });
});


// Broker API Key Authenticated Route
Route::middleware([AuthenticateBroker::class])
    ->prefix('v1')
    ->group(function (): void {
        Route::controller(QuestionnaireAPIController::class)->group(function (): void {
            Route::post(uri: 'broker/create-questionnaire', action: 'storeByBroker');
        });
    });



/** ================================================================================================================= */
// Route::middleware('auth:sanctum')->group(function () {
//     Route::get('users', [UserController::class, 'fetch']);
//     Route::post('logout', [UserController::class, 'logout']);
// });


