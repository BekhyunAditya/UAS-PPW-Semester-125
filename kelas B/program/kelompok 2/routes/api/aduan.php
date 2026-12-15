<?php

use App\Http\Controllers\Api\AduanController;
use Illuminate\Support\Facades\Route;

Route::prefix('aduan')->group(function () {
    Route::post('/', [AduanController::class, 'store'])->middleware('throttle:aduan');
    Route::get('/', [AduanController::class, 'index']);
    Route::get('/{id}', [AduanController::class, 'show'])->whereNumber('id');
    Route::patch('/{id}', [AduanController::class, 'update'])->whereNumber('id');
});
