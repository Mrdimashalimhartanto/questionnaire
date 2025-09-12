<?php

use App\Http\Controllers\API\BrokerApiController;
use App\Http\Controllers\API\BrokerController;
use App\Http\Controllers\Api\CallbackController;
use App\Http\Controllers\API\KtpOcrController;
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

    /**
     * =========================
     * PUBLIC (Frontend Customer)
     * =========================
     * Tidak perlu Basic Auth. Ini yang akan dipanggil oleh Next.js publik.
     */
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
    Route::middleware([AuthenticateBroker::class])->group(function (): void {

        // Endpoint khusus broker untuk membuat instance dari template, dll.
        Route::controller(BrokerApiController::class)->group(function (): void {
            Route::post('questionnaire/create', 'brokerCreateTemplate');
            Route::get('broker/questionnaire-broker', 'listByBroker');
        });

        // (Opsional) Boleh dibatasi hanya broker:
        Route::controller(QuestionnaireInstanceController::class)->group(function (): void {
            Route::post('cancel-questionnaire/cancel/{qnr_id}', 'cancel');
            Route::get('status-questionnaire/status/{qnr_id}', 'getStatus');
        });
    });

    /**
     * ========================
     * ADMIN / INTERNAL (Opsi)
     * ========================
     * Proteksi dengan Basic Auth sekali (tidak maintain session).
     * Cocok untuk tool internal seperti generate/download PDF, OCR, dsb.
     */
    Route::middleware('auth.basic.once')->group(function (): void {

        Route::controller(PDFGeneratorController::class)->group(function (): void {
            Route::post('generator/pdf', 'generatePDF');
            Route::get('generator/pdf/download/{qnr_id}', 'downloadPDF');
        });

        Route::controller(KtpOcrController::class)->group(function (): void {
            Route::post('ocr/ktp', 'upload');
        });

        // Jika register/list broker memang untuk admin internal, letakkan di sini:
        Route::controller(BrokerController::class)->group(function (): void {
            Route::post('broker/register', 'registerBroker');
            Route::get('broker/list', 'listQuestionnaires');
        });
    });

    /**
     * ==========
     * CALLBACKS
     * ==========
     * Menerima notifikasi hasil pengisian/async job dari sistem eksternal.
     * Gunakan 'callback.secret' (middleware buatanmu) untuk memverifikasi secret.
     */
    Route::post('callbacks', [CallbackController::class, 'store'])->middleware('callback.secret');
    Route::get('callbacks', [CallbackController::class, 'index']);
    Route::get('callbacks/{id}', [CallbackController::class, 'show']);
    Route::get('callbacks/by-qnr/{qnr_id}', [CallbackController::class, 'showByQnr']);
});