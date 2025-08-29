<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TranslationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum','RequireApiToken'])->group(function () {
    Route::get('/user', [TranslationController::class, 'user']);
    //    Route::get('/translations', [TranslationController::class, 'index']);
    //    Route::post('/translations', [TranslationController::class, 'store']);
    //    Route::get('/translations/{id}', [TranslationController::class, 'show']);
    //    Route::put('/translations/{id}', [TranslationController::class, 'update']);
    //    Route::delete('/translations/{id}', [TranslationController::class, 'destroy']);
    //    Route::get('/export/translations', [TranslationController::class, 'exportJson']);

    Route::get('translations', [TranslationController::class, 'index']);
    Route::post('translations', [TranslationController::class, 'store']);
    Route::get('translations/export', [TranslationController::class, 'export']); // streamed JSON
    Route::get('translations/{translation}', [TranslationController::class, 'show']);
    Route::put('translations/{translation}', [TranslationController::class, 'update']);
    Route::delete('translations/{translation}', [TranslationController::class, 'destroy']);
});
