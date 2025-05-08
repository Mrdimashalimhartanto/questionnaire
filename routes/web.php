<?php

use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Route;




Route::get('/', function () {
    return view('welcome');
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
