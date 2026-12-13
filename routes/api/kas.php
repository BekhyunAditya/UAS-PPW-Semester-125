<?php

use App\Http\Controllers\Api\KasController;
use Illuminate\Support\Facades\Route;

Route::get('/kategori-kas', [KasController::class, 'kategori']);

Route::prefix('kas')->group(function () {
    Route::get('/', [KasController::class, 'index']);
    Route::post('/', [KasController::class, 'store']);
    Route::get('/{id}', [KasController::class, 'show']);
    Route::patch('/{id}', [KasController::class, 'update']);
    Route::delete('/{id}', [KasController::class, 'destroy']);
});