<?php

use App\Http\Controllers\CallbackController;
use App\Http\Controllers\PDFGeneratorController;
use App\Models\QuestionnaireAnswer;
use App\Models\QuestionnaireInstance;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

Route::get('/', function () {
    return view('welcome');
    // balikin halaman awal
});

Route::get('/encode-id/{rawId}', function ($rawId) {
    return response()->json([
        'raw' => $rawId,
        'encoded' => base64_encode($rawId),
    ]);
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::get('/debug/aes', function () {
    return response()->json([
        'key' => env('AES_SECRET_KEY'),
        'key_length' => strlen(env('AES_SECRET_KEY')),
        'iv' => env('AES_SECRET_IV'),
        'iv_length' => strlen(env('AES_SECRET_IV')),
    ]);
});


// Route::any('{any}', function () {
//     return view('front.index');
// })->where('any', '^(?!api).*$');   // ← ini kuncinya!

Route::get('pdf/preview', action: fn() => View::make('pdf.questionnaire', [
    'qnr_id' => null,
    'questionnaire_name' => 'Contoh Questionnaire',
    'questionnaire_description' => 'Preview tanpa data database',
    'answers' => [],
]));

Route::get('pdf/preview/{qnr_id}', function ($qnr_id) {
    $instance = QuestionnaireInstance::with('questionnaire')->where('qnr_id', $qnr_id)->first();
    $answer = QuestionnaireAnswer::where('qnr_id', $qnr_id)->first();

    if (!$instance || !$answer) {
        return 'Data tidak ditemukan untuk QNR ID: ' . $qnr_id;
    }

    $answers = json_decode($answer->answers_json, true);

    return View::make('pdf.questionnaire', [
        'qnr_id' => $qnr_id,
        'questionnaire_name' => $instance->questionnaire->questionnaire_name ?? '-',
        'questionnaire_description' => $instance->questionnaire->questionnaire_description ?? '-',
        'answers' => $answers,
    ]);
});


// Route web kendala jaringan
Route::get('/health', fn() => response()->json(['ok' => true]));

Route::middleware(['auth'])->group(function () {
    Route::get('admin/callback-logs', [CallbackController::class, 'index'])
        ->name('callback.index');

    // GANTI nama route ini, jangan lagi 'callback.show'
    Route::get('admin/callback-logs/{id}', [CallbackController::class, 'show'])
        ->name('callback.admin.show');

    Route::post('admin/callback-logs/clear', [CallbackController::class, 'clear'])
        ->name('callback.clear');
});

Route::get('/callback/view', [CallbackController::class, 'show'])
    ->name('callback.view');

// Biarkan yang publik ini pakai nama 'callback.show'
Route::get('/callback/show/{external_id}', [CallbackController::class, 'show'])
    ->name('callback.show');

