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



