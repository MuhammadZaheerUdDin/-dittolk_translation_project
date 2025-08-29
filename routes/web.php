<?php

use App\Http\Controllers\TranslationController;
use Illuminate\Support\Facades\Route;

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/translations', [TranslationController::class, 'user']);
