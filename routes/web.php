<?php

use App\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// OCR Routes
Route::get('/ocr', [OcrController::class, 'index'])->name('ocr.index');
Route::post('/ocr/process', [OcrController::class, 'process'])->name('ocr.process');

// API Routes (routes/api.php dosyasında)
Route::prefix('api')->group(function () {
    Route::post('/ocr/process', [OcrController::class, 'apiProcess']);
});