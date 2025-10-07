<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TTSController;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/translate-and-speak', [TTSController::class, 'translateAndSpeak']);
Route::get('/tts-history', [TTSController::class, 'getHistory']);
