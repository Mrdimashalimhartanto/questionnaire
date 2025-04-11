<?php

use App\Http\Controllers\API\UserController;
use App\Http\Controllers\QuestionnaireAnswerController;
use App\Http\Controllers\QuestionnaireController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Login & Register
    Route::post('register', [UserController::class, 'register']);
    Route::post('login', [UserController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('users', [UserController::class, 'fetch']);
        Route::post('logout', [UserController::class, 'logout']);
    });

    Route::get('questionnaires', [QuestionnaireController::class, 'index']);
    Route::post('questionnaires', [QuestionnaireController::class, 'store']);
    Route::get('questionnaires/{questionnaire_id}', [QuestionnaireController::class, 'show']);
    Route::post('questionnaire-answers', [QuestionnaireAnswerController::class, 'store']);
});
